<?php

namespace Tests\Feature;

use App\Models\CashMovement;
use App\Models\User;
use App\Services\CashService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CashTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-23 10:00:00');
        $this->actingAs(User::factory()->create());
    }

    private function add(array $data = [])
    {
        return $this->post('/caisse', $data + [
            'type' => 'supply', 'label' => 'Apport', 'amount' => '500', 'movement_date' => '2026-11-20', 'idempotency_key' => (string) Str::uuid(),
        ]);
    }

    private function balance(): string
    {
        return app(CashService::class)->balance();
    }

    public function test_opening_balance_then_alimentation(): void
    {
        $this->add(['type' => 'initial'])->assertSessionHasNoErrors();
        $this->add(['amount' => '250,500']);

        $this->assertSame('750.500', $this->balance());
        $this->get('/caisse')->assertOk()->assertSee('Solde initial')->assertSee('Apport');
    }

    public function test_opening_balance_is_unique_until_cancelled(): void
    {
        $this->add(['type' => 'initial']);
        $this->add(['type' => 'initial'])->assertSessionHas('error');
        $this->assertSame('500.000', $this->balance());

        $this->post('/caisse/'.CashMovement::sole()->id.'/annuler', ['reason' => 'Erreur'])->assertSessionMissing('error');
        $this->assertSame('0.000', $this->balance());
        $this->add(['type' => 'initial', 'amount' => '600'])->assertSessionMissing('error');
        $this->assertSame('600.000', $this->balance());
        $this->assertDatabaseCount('cash_movements', 3);
    }

    public function test_the_same_form_counts_once(): void
    {
        $key = (string) Str::uuid();
        $this->add(['idempotency_key' => $key]);
        $this->add(['idempotency_key' => $key])->assertSessionMissing('error');
        $this->add(['idempotency_key' => $key, 'amount' => '1'])->assertSessionHas('error');

        $this->assertSame('500.000', $this->balance());
    }

    public function test_a_movement_and_its_reversal_cannot_be_cancelled_again(): void
    {
        $this->add();
        $movement = CashMovement::sole();
        $this->post("/caisse/{$movement->id}/annuler", ['reason' => 'Erreur']);

        $this->post("/caisse/{$movement->id}/annuler", ['reason' => 'Erreur'])->assertSessionHas('error');
        $this->post("/caisse/{$movement->reversal->id}/annuler", ['reason' => 'Erreur'])->assertSessionHas('error');
        $this->assertSame('0.000', $this->balance());
    }

    public function test_payment_movements_cannot_be_typed_by_hand(): void
    {
        $this->add(['type' => 'charge_payment'])->assertSessionHasErrors('type');
        $this->add(['amount' => '-5'])->assertSessionHasErrors('amount');
        $this->add(['movement_date' => '2026-11-24'])->assertSessionHasErrors('movement_date');
        $this->assertDatabaseCount('cash_movements', 0);
    }

    /** @return array<string, array{0: string, 1: ?string, 2: string}> */
    public static function movements(): array
    {
        return ['withdrawal' => ['withdrawal', null, '800.000'], 'deposit' => ['bank_deposit', null, '800.000'],
            'shortage' => ['correction', 'out', '800.000'], 'surplus' => ['correction', 'in', '1200.000']];
    }

    #[DataProvider('movements')]
    public function test_each_manual_movement_goes_in_the_right_direction_and_can_be_cancelled(string $type, ?string $direction, string $expected): void
    {
        $this->add(['type' => 'initial', 'amount' => '1000']);
        $this->add(['type' => $type, 'amount' => '200', 'direction' => $direction, 'notes' => 'Comptage du soir'])->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertSame($expected, $this->balance());

        $movement = CashMovement::where('type', $type)->sole();
        $this->post("/caisse/{$movement->id}/annuler", ['reason' => 'Erreur'])->assertSessionMissing('error');
        $this->assertSame('1000.000', $this->balance());
        $this->get('/caisse')->assertOk()->assertSee('Contre-écriture');
    }

    public function test_direction_of_the_other_types_cannot_be_chosen(): void
    {
        $this->add(['type' => 'initial', 'amount' => '1000']);
        $this->add(['type' => 'withdrawal', 'amount' => '100', 'direction' => 'in']);
        $this->add(['type' => 'supply', 'amount' => '50', 'direction' => 'out']);

        $this->assertSame('950.000', $this->balance());
    }

    public function test_correction_needs_a_direction_and_a_justification(): void
    {
        $this->add(['type' => 'correction', 'direction' => 'in'])->assertSessionHasErrors('notes');
        $this->add(['type' => 'correction', 'notes' => 'Écart'])->assertSessionHasErrors('direction');
        $this->add(['type' => 'correction', 'notes' => 'Écart', 'direction' => 'x'])->assertSessionHasErrors('direction');
        $this->assertDatabaseCount('cash_movements', 0);

        $this->add(['type' => 'correction', 'notes' => 'Écart de comptage', 'direction' => 'in']);
        $this->get('/caisse')->assertSee('Écart de comptage');
    }

    #[DataProvider('exits')]
    public function test_nothing_can_leave_an_empty_cash(string $type): void
    {
        $this->add(['amount' => '100']);
        $this->add(['type' => $type, 'amount' => '100,001', 'direction' => 'out', 'notes' => 'Écart'])->assertSessionHas('error');

        $this->assertSame('100.000', $this->balance());
    }

    public static function exits(): array
    {
        return [['withdrawal'], ['bank_deposit'], ['correction']];
    }

    public function test_money_already_used_blocks_the_cancellation_of_its_supply(): void
    {
        $this->add(['amount' => '100']);
        $supply = CashMovement::sole();
        $this->add(['type' => 'withdrawal', 'amount' => '60']);

        $this->post("/caisse/{$supply->id}/annuler", ['reason' => 'Erreur'])->assertSessionHas('error');
        $this->assertSame('40.000', $this->balance());
    }

    public function test_running_balance_follows_the_journal_order_whatever_the_filters(): void
    {
        $this->add(['type' => 'initial', 'amount' => '1000', 'movement_date' => '2026-11-01']);
        $this->add(['type' => 'withdrawal', 'amount' => '300', 'movement_date' => '2026-11-20', 'label' => 'Retrait']);
        $this->add(['amount' => '50', 'movement_date' => '2026-11-10', 'label' => 'Antidaté']);

        $running = fn (string $query) => $this->get("/caisse$query")->assertOk()->viewData('movements')->pluck('running_balance')->all();
        $this->assertSame(['750.000', '1050.000', '1000.000'], $running(''));
        $this->assertSame(['750.000'], $running('?type=withdrawal'));
        $this->assertSame(['1050.000'], $running('?q=antidat'));
        $this->assertSame(['750.000', '1050.000'], $running('?du=2026-11-02'));
        $this->assertSame([], $running('?q=%25'));
    }

    public function test_period_summary(): void
    {
        $this->add(['type' => 'initial', 'amount' => '1000', 'movement_date' => '2026-11-01']);
        $this->add(['amount' => '50', 'movement_date' => '2026-11-10']);
        $this->add(['type' => 'bank_deposit', 'amount' => '300', 'movement_date' => '2026-11-12']);
        $this->add(['type' => 'withdrawal', 'amount' => '10', 'movement_date' => '2026-11-20']);

        $summary = $this->get('/caisse?du=2026-11-10&au=2026-11-12')->assertOk()->viewData('summary');
        $this->assertSame(['opening' => '1000.000', 'in' => '50.000', 'out' => '300.000', 'closing' => '750.000'], $summary);

        $all = $this->get('/caisse?du=abc&au=2026-02-31&type=x')->assertOk()->viewData('summary');
        $this->assertSame($this->balance(), $all['closing']);
    }
}
