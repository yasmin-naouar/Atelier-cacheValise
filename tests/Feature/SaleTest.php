<?php

namespace Tests\Feature;

use App\Enums\SaleStatus;
use App\Models\CashMovement;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Lot;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use App\Services\CashService;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-23 10:00:00');
        $this->actingAs(User::factory()->create());
    }

    /** Lot of 100 units costing 1 250 DT, so 12,500 DT each. */
    private function lot(): Lot
    {
        $lot = Lot::factory()->finished()->create();
        Charge::factory()->for($lot)->create(['quantity' => '1', 'unit_price' => '1250', 'amount' => '1250.000']);

        return $lot;
    }

    private function data(Lot $lot, array $line = [], array $data = []): array
    {
        return $data + ['sale_date' => '2026-11-20', 'lines' => [$line + ['lot_id' => $lot->id, 'quantity' => 40, 'unit_price' => '45,000', 'discount' => '']]];
    }

    private function draft(?Lot $lot = null, array $line = [], array $data = []): Sale
    {
        $this->post('/factures', $this->data($lot ?? $this->lot(), $line, $data))->assertSessionHasNoErrors();

        return Sale::latest('id')->firstOrFail();
    }

    private function invoice(?Lot $lot = null, array $line = [], array $data = []): Sale
    {
        $sale = $this->draft($lot, $line, $data);
        $this->post("/factures/{$sale->id}/valider")->assertSessionMissing('error');

        return $sale->refresh();
    }

    private function payment(array $data = []): array
    {
        return $data + ['payment_date' => '2026-11-21', 'amount' => '1000', 'method' => 'cash', 'idempotency_key' => (string) Str::uuid()];
    }

    private function balance(): string
    {
        $balance = app(CashService::class)->balance();
        $journal = DB::table('cash_movements')->selectRaw("coalesce(sum(case direction when 'in' then amount else -amount end), 0) as total")->value('total');
        $this->assertSame(0, bccomp($balance, (string) $journal, 3), 'The balance differs from the journal.');

        return $balance;
    }

    /** Section 14: 40 units at 45 DT = 1 800 DT; 1 000 DT in cash leaves 800 DT; the caisse gets 1 000 DT, not 1 800 DT. */
    public function test_acceptance_sale_and_cash_payment(): void
    {
        $sale = $this->invoice();
        $this->assertSame('FAC-2026-001', $sale->number);
        $this->assertSame('1800.000', $sale->total);
        $this->assertSame('À régler', $sale->state()[0]);
        $this->assertSame('0.000', $this->balance());

        $this->post("/factures/{$sale->id}/paiements", $this->payment())->assertSessionMissing('error');

        $this->assertSame('800.000', $sale->remaining());
        $this->assertSame('Partielle', $sale->state()[0]);
        $movement = CashMovement::sole();
        $this->assertSame(['in', '1000.000'], [$movement->direction, $movement->amount]);
        $this->assertSame('1000.000', $this->balance());

        $this->post("/factures/{$sale->id}/paiements", $this->payment(['amount' => '800', 'method' => 'cheque']));
        $this->assertSame('Réglée', $sale->state()[0]);
        $this->assertSame('1000.000', $this->balance());
    }

    /** Section 14: a transfer does not change the cash balance. */
    #[DataProvider('bankMethods')]
    public function test_acceptance_bank_payment_leaves_the_cash_alone(string $method): void
    {
        $sale = $this->invoice();
        $this->post("/factures/{$sale->id}/paiements", $this->payment(['method' => $method]));

        $this->assertSame('800.000', $sale->remaining());
        $this->assertDatabaseCount('cash_movements', 0);
    }

    public static function bankMethods(): array
    {
        return [['transfer'], ['cheque']];
    }

    /** Section 14: the same payment sent twice creates one movement. */
    public function test_acceptance_double_payment(): void
    {
        $sale = $this->invoice();
        $form = $this->payment();

        $this->post("/factures/{$sale->id}/paiements", $form);
        $this->post("/factures/{$sale->id}/paiements", $form)->assertSessionMissing('error');

        $this->assertDatabaseCount('sale_payments', 1);
        $this->assertDatabaseCount('cash_movements', 1);
    }

    /** Section 14: cancelling leaves a reversing entry and the history. */
    public function test_acceptance_cancelled_payment(): void
    {
        $sale = $this->invoice();
        $this->post("/factures/{$sale->id}/paiements", $this->payment());
        $url = "/factures/{$sale->id}/paiements/".SalePayment::sole()->id.'/annuler';

        $this->post($url, ['reason' => 'Chèque en fait'])->assertSessionMissing('error');
        $this->post($url, ['reason' => 'Encore'])->assertSessionHas('error');

        $original = CashMovement::where('direction', 'in')->sole();
        $this->assertSame(['out', '1000.000'], [$original->reversal->direction, $original->reversal->amount]);
        $this->assertSame('0.000', $this->balance());
        $this->assertSame('1800.000', $sale->remaining());
        $this->get("/factures/{$sale->id}")->assertOk()->assertSee('Chèque en fait');
        $this->assertDatabaseHas('activity_logs', ['action' => 'sale.payment_cancelled']);
    }

    public function test_money_already_spent_blocks_the_cancellation_of_its_payment(): void
    {
        $sale = $this->invoice();
        $this->post("/factures/{$sale->id}/paiements", $this->payment());
        $this->post('/charges/'.Charge::sole()->id.'/paiements', $this->payment(['amount' => '600']))->assertSessionMissing('error');

        $this->post("/factures/{$sale->id}/paiements/".SalePayment::sole()->id.'/annuler', ['reason' => 'Erreur'])->assertSessionHas('error');

        $this->assertNull(SalePayment::sole()->cancelled_at);
        $this->assertSame('400.000', $this->balance());
    }

    public function test_cost_is_frozen_at_validation(): void
    {
        $lot = $this->lot();
        $sale = $this->invoice($lot);
        $this->assertSame('12.500', $sale->lines->first()->unit_cost);
        $this->assertSame(['500.000', '1300.000'], [$sale->cost(), $sale->margin()]);

        Charge::factory()->for($lot)->create(['amount' => '750.000']);
        $sale = Sale::find($sale->id);
        $this->assertSame('1300.000', $sale->margin());
        $this->assertSame('20.000', $this->invoice($lot)->lines->first()->unit_cost);
    }

    public function test_invoice_keeps_the_names_it_was_validated_with(): void
    {
        $client = Client::factory()->create(['name' => 'Ancien nom']);
        $lot = $this->lot();
        $sale = $this->invoice($lot, data: ['client_id' => $client->id]);
        $product = $lot->product->name;

        $client->update(['name' => 'Nouveau nom']);
        $lot->product->update(['name' => 'Produit renommé']);

        $this->get("/factures/{$sale->id}")->assertSee('Ancien nom')->assertSee($product)->assertDontSee('Produit renommé');
    }

    public function test_totals_with_several_lines_and_discounts(): void
    {
        [$a, $b] = [$this->lot(), $this->lot()];
        $this->post('/factures', ['sale_date' => '2026-11-20', 'lines' => [
            ['lot_id' => $a->id, 'quantity' => 3, 'unit_price' => '35,500', 'discount' => '6,500'],
            ['lot_id' => $b->id, 'quantity' => 2, 'unit_price' => '45'],
        ]])->assertSessionHasNoErrors();

        $sale = Sale::sole();
        $this->assertSame(['196.500', '6.500', '190.000'], [$sale->subtotal, $sale->discount_total, $sale->total]);
        $this->assertSame(['100.000', '90.000'], $sale->lines->pluck('total')->all());
    }

    public function test_draft_has_no_number_and_can_be_modified_or_deleted(): void
    {
        $sale = $this->draft();
        $this->assertNull($sale->number);
        $this->assertSame(0, $sale->lines->first()->lot->soldQuantity());

        $this->get("/factures/{$sale->id}/modifier")->assertOk();
        $this->put("/factures/{$sale->id}", $this->data($this->lot(), ['quantity' => 2]))->assertSessionMissing('error');
        $this->assertSame('90.000', $sale->refresh()->total);
        $this->assertDatabaseCount('sale_lines', 1);

        $this->post("/factures/{$sale->id}/paiements", $this->payment(['amount' => '1']))->assertSessionHas('error');
        $this->get("/factures/{$sale->id}/pdf")->assertNotFound();

        $this->delete("/factures/{$sale->id}");
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame('FAC-2026-001', $this->invoice()->number);
    }

    public function test_validated_invoice_cannot_be_changed_or_deleted(): void
    {
        $sale = $this->invoice();

        $this->put("/factures/{$sale->id}", $this->data($this->lot()))->assertSessionHas('error');
        $this->delete("/factures/{$sale->id}")->assertSessionHas('error');
        $this->post("/factures/{$sale->id}/valider")->assertSessionHas('error');
        $this->get("/factures/{$sale->id}/modifier")->assertRedirect("/factures/{$sale->id}");

        $this->assertSame('FAC-2026-001', $sale->refresh()->number);
        $this->assertSame('1800.000', $sale->total);
        $this->expectException(LogicException::class);
        $sale->delete();
    }

    public function test_cancelled_invoice_keeps_its_number_and_gives_the_quantity_back(): void
    {
        $lot = $this->lot();
        $sale = $this->invoice($lot);
        $this->post("/factures/{$sale->id}/paiements", $this->payment());
        $this->assertSame(60, $lot->remainingQuantity());

        $this->post("/factures/{$sale->id}/annuler", ['reason' => 'Erreur'])->assertSessionHas('error');
        $this->post("/factures/{$sale->id}/paiements/".SalePayment::sole()->id.'/annuler', ['reason' => 'Erreur']);
        $this->post("/factures/{$sale->id}/annuler", ['reason' => 'Retour client'])->assertSessionMissing('error');

        $this->assertSame(SaleStatus::Cancelled, $sale->refresh()->status);
        $this->assertSame('FAC-2026-001', $sale->number);
        $this->assertSame(100, $lot->remainingQuantity());
        $this->post("/factures/{$sale->id}/paiements", $this->payment())->assertSessionHas('error');
        $this->get("/factures/{$sale->id}")->assertOk()->assertSee('Retour client');
        $this->assertSame('FAC-2026-002', $this->invoice($lot)->number);
    }

    public function test_only_finished_lots_are_sold(): void
    {
        $open = Lot::factory()->create();
        $this->post('/factures', $this->data($open))->assertSessionHasErrors('lines.0.lot_id');

        // Reopened between the draft and the validation.
        $lot = $this->lot();
        $sale = $this->draft($lot);
        $this->post("/lots/{$lot->id}/reouvrir")->assertSessionMissing('error');
        $this->post("/factures/{$sale->id}/valider")->assertSessionHas('error');
        $this->assertNull($sale->refresh()->number);
    }

    public function test_selling_more_than_produced_is_allowed_with_a_warning(): void
    {
        $lot = $this->lot();
        $sale = $this->draft($lot, ['quantity' => 130]);

        $this->get("/factures/{$sale->id}")->assertSee('La vente reste possible');
        $this->post("/factures/{$sale->id}/valider")->assertSessionMissing('error');
        $this->assertSame(-30, $lot->remainingQuantity());
        $this->get('/lots')->assertOk()->assertSee('-30');
        $this->get("/lots/{$lot->id}")->assertOk()->assertSee('-30 unités');
        $this->get('/factures/nouvelle')->assertOk()->assertSee('data-remaining="-30"', false);
    }

    public function test_a_sold_lot_is_protected(): void
    {
        $lot = $this->lot();
        $this->invoice($lot);

        $this->post("/lots/{$lot->id}/reouvrir")->assertSessionHas('error');
        $this->post("/lots/{$lot->id}/annuler", ['reason' => 'Erreur'])->assertSessionHas('error');
        $change = ['quantity' => 100, 'production_date' => '2026-11-01', 'finished_at' => '2026-11-10'];
        $this->put("/lots/{$lot->id}", $change + ['product_id' => Product::factory()->create()->id])->assertSessionHas('error');
        $this->put("/lots/{$lot->id}", $change + ['product_id' => $lot->product_id])->assertSessionMissing('error');

        $this->assertSame('finished', $lot->refresh()->status->value);
    }

    #[DataProvider('invalidLines')]
    public function test_invalid_lines_are_refused(string $field, mixed $value): void
    {
        $this->post('/factures', $this->data($this->lot(), [$field => $value]))->assertSessionHasErrors("lines.0.$field");
        $this->assertDatabaseCount('sales', 0);
        $this->get('/factures/nouvelle')->assertOk();
    }

    public static function invalidLines(): array
    {
        return [['lot_id', 999999], ['quantity', 0], ['quantity', '1.5'], ['quantity', 100001], ['unit_price', '0'], ['unit_price', '-1'], ['unit_price', 'x'],
            ['unit_price', ['1']], ['unit_price', '100000'], ['discount', '-1'], ['discount', '1800,001'], ['discount', 'x']];
    }

    #[DataProvider('invalidSales')]
    public function test_invalid_sales_are_refused(array $change, string $field): void
    {
        $this->post('/factures', $change + $this->data($this->lot()))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('sales', 0);
        $this->get('/factures/nouvelle')->assertOk();
    }

    public static function invalidSales(): array
    {
        return [[['lines' => []], 'lines'], [['lines' => 'x'], 'lines'], [['lines' => ['x']], 'lines.0'], [['client_id' => 999999], 'client_id'],
            [['sale_date' => '2026-11-24'], 'sale_date'], [['sale_date' => ''], 'sale_date']];
    }

    public function test_a_free_invoice_is_refused(): void
    {
        $this->post('/factures', $this->data($this->lot(), ['discount' => '1800']))->assertSessionHasErrors('lines');
    }

    public function test_totals_and_status_cannot_be_injected(): void
    {
        $sale = $this->draft(null, ['total' => '1', 'unit_cost' => '0'], ['number' => 'PIRATE', 'status' => 'validated', 'total' => '1']);

        $this->assertNull($sale->number);
        $this->assertTrue($sale->isDraft());
        $this->assertSame('1800.000', $sale->total);
    }

    public function test_payment_cannot_exceed_what_is_due(): void
    {
        $sale = $this->invoice();
        $this->post("/factures/{$sale->id}/paiements", $this->payment(['amount' => '1800,001']))->assertSessionHas('error');
        $this->assertDatabaseCount('sale_payments', 0);
    }

    public function test_payment_of_another_invoice_cannot_be_cancelled_through_this_one(): void
    {
        $sale = $this->invoice();
        $this->post("/factures/{$sale->id}/paiements", $this->payment());

        $this->post("/factures/{$this->invoice()->id}/paiements/".SalePayment::sole()->id.'/annuler', ['reason' => 'Erreur'])->assertNotFound();
    }

    public function test_pdf_is_produced(): void
    {
        $sale = $this->invoice(data: ['client_id' => Client::factory()->create(['name' => 'Société <b>Éléphant</b>'])->id]);
        $response = $this->get("/factures/{$sale->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $html = view('sales.pdf', ['sale' => $sale, 'company' => config('company')])->render();
        $this->assertStringContainsString('&lt;b&gt;', $html);
        $this->assertStringNotContainsString('Marge', $html);
        $this->assertStringNotContainsString('12,500', $html);

        app(SalesService::class)->cancel($sale, 'Erreur');
        $this->get("/factures/{$sale->id}/pdf")->assertOk();
        $this->assertStringContainsString('ANNULÉE', view('sales.pdf', ['sale' => $sale->refresh(), 'company' => config('company')])->render());
    }

    public function test_list_filters(): void
    {
        $client = Client::factory()->create(['name' => 'Maison du Voyage']);
        $due = $this->invoice(data: ['client_id' => $client->id]);
        $paid = $this->invoice();
        $this->post("/factures/{$paid->id}/paiements", $this->payment(['amount' => '1800']));
        $draft = $this->draft();

        $this->get('/factures')->assertOk()->assertSee($due->number)->assertSee($paid->number)->assertSee($draft->title());
        $this->get('/factures?etat=due')->assertSee($due->number)->assertDontSee($paid->number)->assertDontSee($draft->title());
        $this->get('/factures?etat=paid')->assertSee($paid->number)->assertDontSee($due->number);
        $this->get('/factures?etat=draft')->assertSee($draft->title())->assertDontSee($due->number);
        $this->get('/factures?q=voyage')->assertSee($due->number)->assertDontSee($paid->number);
    }

    public function test_settlements_page(): void
    {
        $sale = $this->invoice();
        $this->post("/factures/{$sale->id}/paiements", $this->payment());
        $this->post("/factures/{$sale->id}/paiements", $this->payment(['amount' => '300', 'method' => 'cheque', 'payment_date' => '2026-11-10']));
        $this->post('/charges/'.Charge::sole()->id.'/paiements', $this->payment(['amount' => '250']));

        $total = fn (string $query) => $this->get("/reglements$query")->assertOk()->viewData('total');
        $this->assertSame('1300.000', $total(''));
        $this->assertSame('1000.000', $total('?mode=cash'));
        $this->assertSame('300.000', $total('?du=2026-11-01&au=2026-11-15'));
        $this->assertSame('250.000', $total('?type=fournisseurs'));
        $this->assertSame('1300.000', $total('?du=2026-02-31&au=abc&mode=x'));
        $this->get('/caisse')->assertOk()->assertSee('Règlement client');
    }

    public function test_login_is_required(): void
    {
        $sale = $this->invoice();
        auth()->logout();

        foreach (['/clients', '/factures', '/factures/nouvelle', "/factures/{$sale->id}", "/factures/{$sale->id}/pdf", '/reglements'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
    }
}
