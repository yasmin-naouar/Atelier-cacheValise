<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmptyAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_works_before_any_data(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['dashboard', 'modeles', 'lots', 'charges', 'clients', 'fournisseurs', 'factures', 'factures/nouvelle', 'reglements', 'caisse', 'rapports', 'rapports?du=&au=', 'profile'] as $page) {
            $this->get("/$page")->assertOk();
        }
    }
}
