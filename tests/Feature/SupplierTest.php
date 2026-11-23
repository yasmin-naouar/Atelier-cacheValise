<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_supplier_is_created_and_modified(): void
    {
        $this->post('/fournisseurs', ['name' => 'Textiles', 'type' => 'fabric', 'city' => 'Sfax'])->assertSessionHasNoErrors();
        $supplier = Supplier::sole();

        $this->put("/fournisseurs/{$supplier->id}", ['name' => 'Textiles', 'type' => 'sewing', 'phone' => '+216 71 000 000'])->assertSessionHasNoErrors();
        $this->assertSame('sewing', $supplier->refresh()->type->value);
        $this->get("/fournisseurs/{$supplier->id}")->assertOk()->assertSee('Fournisseur modifié');
        $this->post('/fournisseurs', ['name' => '', 'type' => 'x'])->assertSessionHasErrors(['name', 'type']);
        $this->get('/fournisseurs/999999')->assertNotFound();
    }

    public function test_only_a_supplier_without_charges_can_be_deleted(): void
    {
        $free = Supplier::factory()->create();
        $used = Supplier::factory()->create();
        Charge::factory()->for($used)->create();

        $this->delete("/fournisseurs/{$free->id}")->assertSessionHas('success');
        $this->delete("/fournisseurs/{$used->id}")->assertSessionHas('error');

        $this->assertSame([$used->id], Supplier::pluck('id')->all());
        $this->assertDatabaseHas('activity_logs', ['action' => 'supplier.deleted', 'subject_id' => $free->id]);
    }

    public function test_search_and_type_filter(): void
    {
        Supplier::factory()->create(['name' => 'Textiles El Wafa', 'city' => 'Sfax']);
        Supplier::factory()->create(['name' => 'Atelier Sahel', 'type' => 'sewing']);

        $this->get('/fournisseurs?q=sfax')->assertSee('El Wafa')->assertDontSee('Sahel');
        $this->get('/fournisseurs?etat=sewing')->assertSee('Sahel')->assertDontSee('El Wafa');
    }
}
