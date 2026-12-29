<?php

namespace Tests\Feature;

use App\Models\CashMovement;
use App\Models\Lot;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\ProductionCostService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_is_consistent(): void
    {
        $this->actingAs(User::factory()->create());
        $now = now();
        $this->seed(DemoSeeder::class);

        $this->artisan('app:check')->assertSuccessful();
        $this->assertTrue(now()->diffInMinutes($now, true) < 5, 'The clock was not restored.');
        $this->assertSame('12.500', app(ProductionCostService::class)->forLot(Lot::orderBy('id')->first())['unit']);
        $this->assertSame(0, CashMovement::query()->withRunningBalance()->get()->filter(fn ($m) => bccomp($m->running_balance, '0', 3) < 0)->count());
        $this->assertSame(0, CashMovement::where('movement_date', '>', now()->format('Y-m-d'))->count());

        $states = Sale::all()->map(fn (Sale $sale) => $sale->state()[0])->unique()->sort()->values()->all();
        $this->assertEqualsCanonicalizing(['Annulée', 'Brouillon', 'Partielle', 'Réglée', 'À régler'], $states);

        foreach (['dashboard', 'modeles', 'lots', 'charges', 'clients', 'fournisseurs', 'factures', 'reglements', 'caisse', 'rapports?du=&au='] as $page) {
            $this->get("/$page")->assertOk();
        }
    }

    public function test_demo_data_never_mixes_with_real_data(): void
    {
        User::factory()->create();
        Product::factory()->create();
        $this->expectException(RuntimeException::class);

        $this->seed(DemoSeeder::class);
    }

    public function test_demo_data_is_refused_in_production(): void
    {
        User::factory()->create();
        $this->app['env'] = 'production';
        $this->expectExceptionMessage('interdites en production');

        $this->app->make(DemoSeeder::class)->run();
    }
}
