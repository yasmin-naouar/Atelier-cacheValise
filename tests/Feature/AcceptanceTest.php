<?php

namespace Tests\Feature;

use App\Models\CashMovement;
use App\Models\Charge;
use App\Models\ChargePayment;
use App\Models\Lot;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use App\Services\CashService;
use App\Services\ProductionCostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Section 14 of the specification, played in order through the screens.
 */
class AcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private function send(string $uri, array $data = []): void
    {
        $this->post($uri, $data)->assertRedirect()->assertSessionHasNoErrors()->assertSessionMissing('error');
    }

    private function payment(string $amount, string $method = 'cash'): array
    {
        return ['amount' => $amount, 'method' => $method, 'payment_date' => now()->format('Y-m-d'), 'idempotency_key' => (string) Str::uuid()];
    }

    private function balance(): string
    {
        return app(CashService::class)->balance();
    }

    public function test_section_14(): void
    {
        $this->actingAs(User::factory()->create());
        $today = now()->format('Y-m-d');

        // 1. Créer un modèle puis un lot de 100 unités.
        $this->send('/modeles', ['reference' => 'CV002', 'name' => 'Cache-valise moyen', 'suggested_price' => '45,000']);
        $this->send('/lots', ['product_id' => Product::sole()->id, 'quantity' => 100, 'production_date' => $today]);
        $lot = Lot::sole();

        // 2. Charges de 1 250 DT : coût unitaire de 12,500 DT.
        foreach (['fabric' => '800', 'sewing' => '250', 'printing' => '150', 'other' => '50'] as $category => $price) {
            $this->send('/charges', ['lot_id' => $lot->id, 'category' => $category, 'charge_date' => $today, 'label' => $category, 'quantity' => '1', 'unit_price' => $price]);
        }
        $this->assertSame('12.500', app(ProductionCostService::class)->forLot($lot)['unit']);
        $this->send("/lots/{$lot->id}/terminer", ['finished_at' => $today]);

        // 3. Facture de 40 unités à 45 DT : 1 800 DT.
        $this->send('/factures', ['sale_date' => $today, 'lines' => [['lot_id' => $lot->id, 'quantity' => 40, 'unit_price' => '45,000']]]);
        $sale = Sale::sole();
        $this->send("/factures/{$sale->id}/valider");
        $this->assertSame('1800.000', $sale->refresh()->total);

        // 4 et 5. Règlement espèces de 1 000 DT : reste 800 DT, entrée de caisse de 1 000 DT.
        $this->send("/factures/{$sale->id}/paiements", $this->payment('1000'));
        $this->assertSame('800.000', $sale->remaining());
        $this->assertSame('1000.000', CashMovement::sole()->amount);
        $this->assertSame('1000.000', $this->balance());

        // 6. Paiement fournisseur de 300 DT en espèces : sortie de 300 DT.
        $charge = Charge::where('category', 'fabric')->sole();
        $this->send("/charges/{$charge->id}/paiements", $this->payment('300'));
        $this->assertSame('300.000', CashMovement::where('direction', 'out')->sole()->amount);
        $this->assertSame('700.000', $this->balance());

        // 7. Règlement par virement : la caisse ne change pas.
        $this->send("/factures/{$sale->id}/paiements", $this->payment('200', 'transfer'));
        $this->assertSame('600.000', $sale->remaining());
        $this->assertSame('700.000', $this->balance());

        // 8. Double enregistrement : un seul mouvement.
        $form = $this->payment('100');
        $this->send("/factures/{$sale->id}/paiements", $form);
        $this->send("/factures/{$sale->id}/paiements", $form);
        $this->assertSame(1, SalePayment::where('amount', '100')->count());
        $this->assertSame('800.000', $this->balance());

        // 9. Annulation : contre-écriture et historique.
        $payment = ChargePayment::sole();
        $this->send("/charges/{$charge->id}/paiements/{$payment->id}/annuler", ['reason' => 'Erreur de saisie']);
        $this->assertSame('in', CashMovement::where('dedupe_key', $payment->cashKey())->sole()->reversal->direction);
        $this->assertSame('1100.000', $this->balance());
        $this->assertDatabaseHas('activity_logs', ['action' => 'charge.payment_cancelled', 'subject_id' => $charge->id]);

        $this->artisan('app:check')->assertSuccessful();
    }

    public function test_integrity_check_detects_damage(): void
    {
        $this->test_section_14();

        $damages = [
            'balance' => fn () => DB::table('cash_registers')->update(['balance' => 1]),
            'movement amount' => fn () => DB::table('cash_movements')->where('type', 'sale_payment')->limit(1)->update(['amount' => 5]),
            'bank payment in cash' => fn () => DB::table('sale_payments')->where('amount', '100')->update(['method' => 'cheque']),
            'missing reversal' => fn () => DB::table('cash_movements')->whereNotNull('reversal_of_id')->delete(),
            'uncancelled payment' => fn () => DB::table('charge_payments')->update(['cancelled_at' => null]),
            'invoice total' => fn () => DB::table('sales')->update(['total' => 1801]),
            'missing cost' => fn () => DB::table('sale_lines')->update(['unit_cost' => null]),
            'cancelled with payments' => fn () => DB::table('sales')->update(['status' => 'cancelled']),
        ];

        foreach ($damages as $name => $damage) {
            DB::beginTransaction();
            $damage();
            $this->assertSame(1, $this->withoutMockingConsoleOutput()->artisan('app:check'), $name);
            DB::rollBack();
        }

        $this->assertSame(0, $this->artisan('app:check'));
    }
}
