<?php

namespace Tests\Feature;

use App\Models\CashMovement;
use App\Models\Charge;
use App\Models\ChargePayment;
use App\Models\Lot;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CashService;
use App\Services\ProductionCostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChargeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-23 10:00:00');
        $this->actingAs(User::factory()->create());
    }

    private function data(array $data = []): array
    {
        return $data + [
            'lot_id' => $data['lot_id'] ?? Lot::factory()->create()->id,
            'category' => 'fabric',
            'charge_date' => '2026-11-10',
            'label' => 'Tissu',
            'quantity' => '1',
            'unit_price' => '800,000',
        ];
    }

    private function payment(array $data = []): array
    {
        return $data + [
            'payment_date' => '2026-11-20',
            'amount' => '300,000',
            'method' => 'cash',
            'idempotency_key' => (string) Str::uuid(),
        ];
    }

    private function fund(string $amount = '1000,000'): void
    {
        $this->post('/caisse', [
            'type' => 'initial', 'label' => 'Ouverture', 'amount' => $amount, 'movement_date' => '2026-11-01', 'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');
    }

    private function balance(): string
    {
        $balance = app(CashService::class)->balance();
        $journal = DB::table('cash_movements')->selectRaw("coalesce(sum(case direction when 'in' then amount else -amount end), 0) as total")->value('total');
        $this->assertSame(0, bccomp($balance, (string) $journal, 3), 'The balance differs from the journal.');

        return $balance;
    }

    /** Section 14: charges of 1 250 DT on 100 units give 12,500 DT per unit. */
    public function test_acceptance_unit_cost(): void
    {
        $lot = Lot::factory()->create(['quantity' => 100]);

        foreach (['fabric' => ['100', '8,000'], 'sewing' => ['100', '2,500'], 'printing' => ['1', '150'], 'other' => ['1', '50']] as $category => [$quantity, $price]) {
            $this->post('/charges', $this->data(['lot_id' => $lot->id, 'category' => $category, 'quantity' => $quantity, 'unit_price' => $price]))->assertSessionHasNoErrors();
        }

        $cost = app(ProductionCostService::class)->forLot($lot);
        $this->assertSame(['fabric' => '800.000', 'sewing' => '250.000', 'printing' => '150.000', 'other' => '50.000'], $cost['categories']);
        $this->assertSame('1250.000', $cost['total']);
        $this->assertSame('12.500', $cost['unit']);
        $this->get("/lots/{$lot->id}")->assertOk()->assertSee('12,500');
    }

    /** Section 14: a cash supplier payment of 300 DT takes exactly 300 DT out of the caisse. */
    public function test_acceptance_cash_payment(): void
    {
        $this->fund();
        $charge = Charge::factory()->create();

        $this->post("/charges/{$charge->id}/paiements", $this->payment())->assertSessionHasNoErrors()->assertSessionMissing('error');

        $this->assertSame('700.000', $this->balance());
        $movement = CashMovement::where('type', 'charge_payment')->sole();
        $this->assertSame(['out', '300.000'], [$movement->direction, $movement->amount]);
        $this->assertSame('500.000', $charge->remaining());
        $this->assertSame('Partielle', $charge->state()[0]);
    }

    /** Section 14: a bank transfer does not change the cash balance. */
    #[DataProvider('bankMethods')]
    public function test_acceptance_bank_payment_leaves_the_cash_alone(string $method): void
    {
        $this->fund();
        $charge = Charge::factory()->create();

        $this->post("/charges/{$charge->id}/paiements", $this->payment(['method' => $method]))->assertSessionMissing('error');

        $this->assertSame('500.000', $charge->remaining());
        $this->assertSame('1000.000', $this->balance());
        $this->assertDatabaseCount('cash_movements', 1);

        $this->post("/charges/{$charge->id}/paiements/".ChargePayment::sole()->id.'/annuler', ['reason' => 'Erreur']);
        $this->assertSame('800.000', $charge->remaining());
        $this->assertDatabaseCount('cash_movements', 1);
    }

    public static function bankMethods(): array
    {
        return [['transfer'], ['cheque']];
    }

    /** Section 14: the same payment sent twice creates a single movement. */
    public function test_acceptance_double_payment(): void
    {
        $this->fund();
        $charge = Charge::factory()->create();
        $form = $this->payment();

        $this->post("/charges/{$charge->id}/paiements", $form);
        $this->post("/charges/{$charge->id}/paiements", $form)->assertSessionMissing('error');
        $this->assertSame('700.000', $this->balance());

        // Same form, different content, or another charge: refused, not silently ignored.
        $this->post("/charges/{$charge->id}/paiements", ['amount' => '100'] + $form)->assertSessionHas('error');
        $this->post('/charges/'.Charge::factory()->create()->id.'/paiements', $form)->assertSessionHas('error');

        $this->assertDatabaseCount('charge_payments', 1);
        $this->assertDatabaseCount('cash_movements', 2);
        $this->assertSame('700.000', $this->balance());
    }

    /** Section 14: cancelling leaves a reversing entry and the history. */
    public function test_acceptance_cancelled_payment(): void
    {
        $this->fund();
        $charge = Charge::factory()->create();
        $this->post("/charges/{$charge->id}/paiements", $this->payment());
        $url = "/charges/{$charge->id}/paiements/".ChargePayment::sole()->id.'/annuler';

        $this->post($url, ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post($url, ['reason' => 'Mauvais montant'])->assertSessionMissing('error');
        $this->post($url, ['reason' => 'Encore'])->assertSessionHas('error');

        $original = CashMovement::where('direction', 'out')->sole();
        $this->assertSame('300.000', $original->reversal->amount);
        $this->assertSame('in', $original->reversal->direction);
        $this->assertSame('1000.000', $this->balance());
        $this->assertSame('800.000', $charge->remaining());
        $this->assertDatabaseHas('activity_logs', ['action' => 'charge.payment_cancelled', 'subject_id' => $charge->id]);
        $this->get("/charges/{$charge->id}")->assertOk()->assertSee('Mauvais montant');
        $this->get('/caisse')->assertOk()->assertSee('Contre-écriture');
    }

    public function test_cash_cannot_go_below_zero_unless_configured(): void
    {
        $this->fund('299,999');
        $charge = Charge::factory()->create();

        $this->post("/charges/{$charge->id}/paiements", $this->payment())->assertSessionHas('error');
        $this->assertDatabaseCount('charge_payments', 0);
        $this->assertSame('299.999', $this->balance());

        config(['cash.allow_negative' => true]);
        $this->post("/charges/{$charge->id}/paiements", $this->payment())->assertSessionMissing('error');
        $this->assertSame('-0.001', $this->balance());
    }

    public function test_payment_cannot_exceed_what_is_due(): void
    {
        $this->fund();
        $charge = Charge::factory()->create();

        $this->post("/charges/{$charge->id}/paiements", $this->payment(['amount' => '800,001']))->assertSessionHas('error');
        $this->post("/charges/{$charge->id}/paiements", $this->payment(['amount' => '800']))->assertSessionMissing('error');
        $this->assertSame('Payée', $charge->state()[0]);
        $this->post("/charges/{$charge->id}/paiements", $this->payment(['amount' => '0,001']))->assertSessionHas('error');
    }

    #[DataProvider('invalidPayments')]
    public function test_invalid_payments_are_refused(string $field, mixed $value): void
    {
        $charge = Charge::factory()->create();

        $this->post("/charges/{$charge->id}/paiements", [$field => $value] + $this->payment())->assertSessionHasErrors($field);
        $this->assertDatabaseCount('charge_payments', 0);
    }

    public static function invalidPayments(): array
    {
        return [['amount', '0'], ['amount', '-1'], ['amount', '1,2345'], ['method', 'crypto'], ['payment_date', '2026-11-24'], ['idempotency_key', ''], ['idempotency_key', 'x']];
    }

    #[DataProvider('invalidCharges')]
    public function test_invalid_charges_are_refused(string $field, mixed $value): void
    {
        $this->post('/charges', [$field => $value] + $this->data())->assertSessionHasErrors($field);
        $this->assertDatabaseCount('charges', 0);
    }

    public static function invalidCharges(): array
    {
        return [['lot_id', 999999], ['supplier_id', 999999], ['category', 'x'], ['charge_date', ''], ['label', ''], ['quantity', '0'], ['quantity', '1e2'], ['unit_price', '-1'], ['unit_price', '0,0001'], ['unit_price', '1000000']];
    }

    public function test_amount_is_computed_by_the_server_and_rounded(): void
    {
        $this->post('/charges', $this->data(['quantity' => '2,5', 'unit_price' => '3,333', 'amount' => '1', 'number' => 'PIRATE']))->assertSessionHasNoErrors();
        $charge = Charge::sole();
        $this->assertSame('8.333', $charge->amount);
        $this->assertSame('CHG-2026-001', $charge->number);

        $this->post('/charges', $this->data(['quantity' => '0,001', 'unit_price' => '0,001']))->assertSessionHasErrors('unit_price');
        $this->post('/charges', $this->data(['quantity' => '999999,999', 'unit_price' => '999999,999']))->assertSessionHasNoErrors();
    }

    public function test_unit_cost_is_rounded_to_three_decimals(): void
    {
        $lot = Lot::factory()->create(['quantity' => 3]);
        Charge::factory()->for($lot)->create(['amount' => '200.000']);

        $this->assertSame('66.667', app(ProductionCostService::class)->forLot($lot)['unit']);
    }

    public function test_charge_is_modified_but_never_below_what_is_paid(): void
    {
        $this->fund();
        $charge = Charge::factory()->create();
        $this->post("/charges/{$charge->id}/paiements", $this->payment());
        $data = $this->data(['lot_id' => $charge->lot_id]);

        $this->put("/charges/{$charge->id}", ['unit_price' => '299,999'] + $data)->assertSessionHas('error');
        $this->put("/charges/{$charge->id}", ['unit_price' => '300'] + $data)->assertSessionMissing('error');

        $this->assertSame('300.000', $charge->refresh()->amount);
        $this->assertSame('Payée', $charge->state()[0]);
        $this->assertSame('300.000', $charge->activities()->first()->details['after']['amount']);
    }

    public function test_cancelled_charge_leaves_the_cost_and_needs_its_payments_cancelled_first(): void
    {
        $this->fund();
        $charge = Charge::factory()->create();
        $this->post("/charges/{$charge->id}/paiements", $this->payment());

        $this->post("/charges/{$charge->id}/annuler", ['reason' => 'Erreur'])->assertSessionHas('error');
        $this->post("/charges/{$charge->id}/paiements/".ChargePayment::sole()->id.'/annuler', ['reason' => 'Erreur']);
        $this->post("/charges/{$charge->id}/annuler", ['reason' => 'Erreur'])->assertSessionMissing('error');

        $this->assertTrue($charge->refresh()->isCancelled());
        $this->assertSame('0.000', app(ProductionCostService::class)->forLot($charge->lot)['total']);
        $this->post("/charges/{$charge->id}/paiements", $this->payment())->assertSessionHas('error');
        $this->put("/charges/{$charge->id}", $this->data(['lot_id' => $charge->lot_id]))->assertSessionHas('error');
        $this->get("/charges/{$charge->id}")->assertOk()->assertDontSee('payment-create');
    }

    public function test_cancelled_lot_gets_no_new_charge(): void
    {
        $cancelled = Lot::factory()->cancelled()->create();
        $this->post('/charges', $this->data(['lot_id' => $cancelled->id]))->assertSessionHas('error');
        $this->assertDatabaseCount('charges', 0);

        $charge = Charge::factory()->create();
        $this->put("/charges/{$charge->id}", $this->data(['lot_id' => $cancelled->id]))->assertSessionHas('error');
        $this->assertNotSame($cancelled->id, $charge->refresh()->lot_id);
    }

    public function test_payment_of_another_charge_cannot_be_cancelled_through_this_one(): void
    {
        $this->fund();
        $charge = Charge::factory()->create();
        $this->post("/charges/{$charge->id}/paiements", $this->payment());

        $this->post('/charges/'.Charge::factory()->create()->id.'/paiements/'.ChargePayment::sole()->id.'/annuler', ['reason' => 'Erreur'])->assertNotFound();
    }

    public function test_search_and_filters(): void
    {
        $this->fund();
        $due = Charge::factory()->create(['number' => 'CHG-A', 'label' => 'Velours']);
        $paid = Charge::factory()->create(['number' => 'CHG-B', 'category' => 'sewing']);
        Charge::factory()->create(['number' => 'CHG-C', 'cancelled_at' => now()]);
        $this->post("/charges/{$paid->id}/paiements", $this->payment(['amount' => '800']));

        $this->get('/charges')->assertOk()->assertSee('CHG-A')->assertSee('CHG-B')->assertSee('CHG-C');
        $this->get('/charges?etat=due')->assertSee('CHG-A')->assertDontSee('CHG-B')->assertDontSee('CHG-C');
        $this->get('/charges?etat=paid')->assertSee('CHG-B')->assertDontSee('CHG-A')->assertDontSee('CHG-C');
        $this->get('/charges?etat=cancelled')->assertSee('CHG-C')->assertDontSee('CHG-A');
        $this->get('/charges?categorie=sewing')->assertSee('CHG-B')->assertDontSee('CHG-A');
        $this->get('/charges?q=velours')->assertSee('CHG-A')->assertDontSee('CHG-B');
        $this->get('/charges?q='.$due->lot->number.'&etat=due')->assertSee('CHG-A');
    }

    public function test_accounting_records_cannot_be_deleted_or_rewritten(): void
    {
        $this->fund();
        $charge = Charge::factory()->create();
        $this->post("/charges/{$charge->id}/paiements", $this->payment());

        foreach ([fn () => $charge->delete(), fn () => ChargePayment::sole()->delete(), fn () => CashMovement::first()->delete(), fn () => CashMovement::first()->update(['amount' => 1])] as $attempt) {
            try {
                $attempt();
                $this->fail('An accounting record was changed.');
            } catch (LogicException) {
            }
        }

        $this->assertSame('700.000', $this->balance());
    }

    public function test_supplier_balance_follows_its_charges(): void
    {
        $this->fund();
        $supplier = Supplier::factory()->create();
        $charge = Charge::factory()->for($supplier)->create();
        Charge::factory()->for($supplier)->create(['amount' => '50.000', 'cancelled_at' => now()]);
        $this->post("/charges/{$charge->id}/paiements", $this->payment());

        $row = Supplier::query()->withBalance()->sole();
        $this->assertSame(['800.000', '300.000', '500.000'], [$row->charged_total, $row->paid_total, $row->due_total]);
        $this->get("/fournisseurs/{$supplier->id}")->assertOk()->assertSee($charge->number);
        $this->get('/fournisseurs')->assertOk()->assertSee('500,000');
    }

    public function test_login_is_required(): void
    {
        $charge = Charge::factory()->create();
        auth()->logout();

        foreach (['/charges', "/charges/{$charge->id}", '/fournisseurs', '/caisse'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
        $this->post("/charges/{$charge->id}/paiements", $this->payment())->assertRedirect(route('login'));
        $this->assertDatabaseCount('charge_payments', 0);
    }
}
