<?php

namespace Tests\Feature;

use App\Enums\LotStatus;
use App\Models\Lot;
use App\Models\Product;
use App\Models\User;
use App\Services\LotService;
use App\Services\SequenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class LotTest extends TestCase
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
            'product_id' => $data['product_id'] ?? Product::factory()->create()->id,
            'quantity' => 100,
            'production_date' => '2026-11-20',
        ];
    }

    /** Section 14: « Créer un modèle puis un lot de 100 unités. » */
    public function test_acceptance_create_a_product_then_a_lot_of_100_units(): void
    {
        $this->post('/modeles', ['reference' => 'CV002', 'name' => 'Cache-valise moyen', 'suggested_price' => '45,000'])->assertSessionHasNoErrors();
        $this->post('/lots', $this->data(['product_id' => Product::sole()->id]))->assertSessionHasNoErrors();

        $lot = Lot::sole();
        $this->assertSame('LOT-2026-001', $lot->number);
        $this->assertSame(100, $lot->quantity);
        $this->assertSame(LotStatus::Preparation, $lot->status);
        $this->get("/lots/{$lot->id}")->assertOk()->assertSee('LOT-2026-001')->assertSee('100 unités')->assertSee('Lot créé');
    }

    public function test_numbers_follow_each_other_and_restart_each_year(): void
    {
        foreach (['2026-01-01', '2026-12-31', '2027-01-01'] as $date) {
            $this->post('/lots', $this->data(['production_date' => $date]));
        }

        $this->assertSame(['LOT-2026-001', 'LOT-2026-002', 'LOT-2027-001'], Lot::orderBy('id')->pluck('number')->all());
    }

    public function test_a_failed_creation_gives_its_number_back(): void
    {
        try {
            DB::transaction(function () {
                app(SequenceService::class)->next('LOT', 2026);
                throw new RuntimeException;
            });
        } catch (RuntimeException) {
        }

        $this->assertSame('LOT-2026-001', app(LotService::class)->create($this->data())->number);
    }

    public function test_number_and_status_cannot_be_injected(): void
    {
        $this->post('/lots', $this->data(['number' => 'PIRATE', 'status' => 'finished', 'finished_at' => '2026-11-21']));

        $lot = Lot::sole();
        $this->assertSame('LOT-2026-001', $lot->number);
        $this->assertSame(LotStatus::Preparation, $lot->status);
        $this->assertNull($lot->finished_at);
    }

    #[DataProvider('invalid')]
    public function test_invalid_lots_are_refused(string $field, mixed $value): void
    {
        $this->post('/lots', [$field => $value] + $this->data())->assertSessionHasErrors($field);
        $this->assertDatabaseCount('lots', 0);
    }

    public static function invalid(): array
    {
        return [['quantity', 0], ['quantity', -1], ['quantity', '1.5'], ['quantity', ''], ['product_id', 999999], ['product_id', ''],
            ['production_date', ''], ['production_date', '2026-02-30'], ['production_date', '1990-01-01'], ['started_at', 'hier']];
    }

    public function test_an_inactive_product_is_refused_for_a_new_lot_but_kept_on_its_own_lot(): void
    {
        $product = Product::factory()->inactive()->create();
        $this->post('/lots', $this->data(['product_id' => $product->id]))->assertSessionHasErrors('product_id');

        $lot = Lot::factory()->for($product)->create();
        $this->put("/lots/{$lot->id}", $this->data(['product_id' => $product->id, 'quantity' => 80]))->assertSessionHasNoErrors();
        $this->assertSame(80, $lot->refresh()->quantity);

        $other = Product::factory()->inactive()->create();
        $this->put("/lots/{$lot->id}", $this->data(['product_id' => $other->id]))->assertSessionHasErrors('product_id');
    }

    public function test_changes_are_recorded_with_the_old_and_new_values(): void
    {
        $lot = Lot::factory()->create();
        $same = ['product_id' => $lot->product_id, 'quantity' => 100, 'production_date' => '2026-11-01'];

        $this->put("/lots/{$lot->id}", $same);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'lot.updated']);

        $this->put("/lots/{$lot->id}", ['quantity' => 120] + $same);
        $this->assertEquals(['before' => ['quantity' => 100], 'after' => ['quantity' => 120]], $lot->activities()->first()->details);
    }

    public function test_lot_is_finished_then_reopened(): void
    {
        $lot = Lot::factory()->create(['started_at' => '2026-11-05']);

        $this->post("/lots/{$lot->id}/terminer", ['finished_at' => '2026-11-04'])->assertSessionHas('error');
        $this->post("/lots/{$lot->id}/terminer", ['finished_at' => '2026-11-24'])->assertSessionHasErrors('finished_at');
        $this->assertSame(LotStatus::Preparation, $lot->refresh()->status);

        $this->post("/lots/{$lot->id}/terminer", ['finished_at' => '2026-11-20'])->assertSessionHasNoErrors();
        $this->assertSame(LotStatus::Finished, $lot->refresh()->status);
        $this->assertSame('2026-11-20', $lot->finished_at->format('Y-m-d'));

        $this->post("/lots/{$lot->id}/reouvrir");
        $this->assertSame(LotStatus::Preparation, $lot->refresh()->status);
        $this->assertNull($lot->finished_at);
    }

    public function test_end_date_of_a_finished_lot_cannot_precede_its_start(): void
    {
        $lot = Lot::factory()->finished()->create();

        $this->put("/lots/{$lot->id}", $this->data(['product_id' => $lot->product_id, 'started_at' => '2026-11-10', 'finished_at' => '2026-11-09']))
            ->assertSessionHasErrors('finished_at');
    }

    public function test_cancellation_needs_a_reason_and_is_final(): void
    {
        $lot = Lot::factory()->create();

        $this->post("/lots/{$lot->id}/annuler", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/lots/{$lot->id}/annuler", ['reason' => 'Tissu défectueux'])->assertSessionHasNoErrors();
        $this->assertSame(LotStatus::Cancelled, $lot->refresh()->status);

        $this->post("/lots/{$lot->id}/annuler", ['reason' => 'Encore'])->assertSessionHas('error');
        $this->post("/lots/{$lot->id}/terminer", ['finished_at' => '2026-11-20'])->assertSessionHas('error');
        $this->post("/lots/{$lot->id}/reouvrir")->assertSessionHas('error');
        $this->put("/lots/{$lot->id}", $this->data(['product_id' => $lot->product_id, 'quantity' => 5]))->assertSessionHas('error');

        $this->assertSame(100, $lot->refresh()->quantity);
        $this->assertSame(1, $lot->activities()->count());
        $this->get("/lots/{$lot->id}")->assertSee('Tissu défectueux')->assertDontSee('lot-edit');
    }

    public function test_search_and_status_filters(): void
    {
        $lot = Lot::factory()->create(['number' => 'LOT-A']);
        Lot::factory()->cancelled()->create(['number' => 'LOT-B']);

        $this->get('/lots?q='.$lot->product->reference)->assertSee('LOT-A')->assertDontSee('LOT-B');
        $this->get('/lots?etat=cancelled')->assertSee('LOT-B')->assertDontSee('LOT-A');
        $this->get('/lots?etat=inconnu')->assertOk()->assertSee('LOT-A')->assertSee('LOT-B');
    }

    public function test_lots_need_an_active_product_first(): void
    {
        $this->get('/lots')->assertOk()->assertSee('il faut au moins un modèle actif')->assertDontSee('Créer un lot');
    }

    public function test_login_is_required(): void
    {
        $lot = Lot::factory()->create();
        auth()->logout();

        $this->get('/lots')->assertRedirect(route('login'));
        $this->get("/lots/{$lot->id}")->assertRedirect(route('login'));
        $this->post("/lots/{$lot->id}/annuler", ['reason' => 'xxx'])->assertRedirect(route('login'));
    }
}
