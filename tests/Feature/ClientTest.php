<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Lot;
use App\Models\Sale;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function sale(Client $client): Sale
    {
        $sales = app(SalesService::class);

        return $sales->createDraft(['client_id' => $client->id, 'sale_date' => '2026-11-20', 'lines' => [
            ['lot_id' => Lot::factory()->finished()->create()->id, 'quantity' => 2, 'unit_price' => '45'],
        ]]);
    }

    public function test_client_is_created_and_modified(): void
    {
        $this->post('/clients', ['name' => 'Maison', 'email' => 'a@example.com'])->assertSessionHasNoErrors();
        $client = Client::sole();
        $this->put("/clients/{$client->id}", ['name' => 'Maison du Voyage', 'email' => ''])->assertSessionHasNoErrors();

        $this->assertNull($client->refresh()->email);
        $this->get("/clients/{$client->id}")->assertOk()->assertSee('Maison du Voyage')->assertSee('Client modifié');
        $this->post('/clients', ['name' => '', 'email' => 'x'])->assertSessionHasErrors(['name', 'email']);
    }

    public function test_balance_counts_validated_sales_only(): void
    {
        $client = Client::factory()->create(['name' => 'Débiteur']);
        Client::factory()->create(['name' => 'Sans dette']);
        $this->sale($client);
        $sale = app(SalesService::class)->validate($this->sale($client));
        app(PaymentService::class)->pay($sale, ['payment_date' => '2026-11-21', 'amount' => '30', 'method' => 'transfer', 'idempotency_key' => (string) Str::uuid()]);

        $row = Client::query()->withBalance()->find($client->id);
        $this->assertSame(['90.000', '30.000', '60.000'], [$row->sold_total, $row->paid_total, $row->due_total]);
        $this->get('/clients?etat=due')->assertOk()->assertSee('Débiteur')->assertDontSee('Sans dette');
        $this->get("/clients/{$client->id}")->assertOk()->assertSee($sale->number)->assertSee('60,000');
    }

    public function test_only_a_client_without_sales_can_be_deleted(): void
    {
        [$free, $used] = Client::factory(2)->create();
        $this->sale($used);

        $this->delete("/clients/{$free->id}")->assertSessionHas('success');
        $this->delete("/clients/{$used->id}")->assertSessionHas('error');
        $this->assertSame([$used->id], Client::pluck('id')->all());
    }
}
