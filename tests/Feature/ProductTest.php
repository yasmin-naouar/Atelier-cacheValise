<?php

namespace Tests\Feature;

use App\Models\Lot;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $data = []): array
    {
        return $data + ['reference' => 'zz701', 'name' => 'Cache-valise petit', 'suggested_price' => '37,250'];
    }

    private function admin(): static
    {
        return $this->actingAs(User::factory()->create())->from('/modeles');
    }

    public function test_product_is_created_with_a_french_amount(): void
    {
        $this->admin()->post('/modeles', $this->data())->assertSessionHasNoErrors()->assertRedirect('/modeles');

        $product = Product::sole();
        $this->assertSame('ZZ701', $product->reference);
        $this->assertSame('37.250', $product->suggested_price);
        $this->assertTrue($product->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'product.created', 'subject_id' => $product->id]);
        $this->get('/modeles')->assertOk()->assertSee('ZZ701')->assertSee(Money::format('37.250'));
    }

    public function test_reference_is_unique_whatever_the_case(): void
    {
        Product::factory()->create(['reference' => 'ZZ701']);

        $this->admin()->post('/modeles', $this->data())->assertSessionHasErrors('reference');
        $this->assertDatabaseCount('products', 1);
    }

    #[DataProvider('badPrices')]
    public function test_invalid_prices_are_refused(mixed $price): void
    {
        $this->admin()->post('/modeles', $this->data(['suggested_price' => $price]))->assertSessionHasErrors('suggested_price');
    }

    public static function badPrices(): array
    {
        return [[''], ['0'], ['-5'], ['abc'], ['1,2345'], ['1e3'], ['1.250,500'], [['35']], ['1000000000']];
    }

    public function test_product_can_be_modified_and_keep_its_reference(): void
    {
        $product = Product::factory()->create(['reference' => 'ZZ701']);

        $this->admin()->put("/modeles/{$product->id}", $this->data(['name' => 'Nouveau', 'suggested_price' => '36,5']))->assertSessionHasNoErrors();

        $this->assertSame('36.500', $product->refresh()->suggested_price);
        $this->assertDatabaseHas('activity_logs', ['action' => 'product.updated']);
    }

    public function test_product_is_deactivated_then_activated(): void
    {
        $product = Product::factory()->create();

        $this->admin()->patch("/modeles/{$product->id}/etat", ['is_active' => 0]);
        $this->patch("/modeles/{$product->id}/etat", ['is_active' => 0]);
        $this->assertFalse($product->refresh()->is_active);
        $this->assertSame(1, \DB::table('activity_logs')->where('action', 'product.deactivated')->count());

        $this->patch("/modeles/{$product->id}/etat", ['is_active' => 1]);
        $this->assertTrue($product->refresh()->is_active);
    }

    public function test_search_and_state_filters(): void
    {
        Product::factory()->create(['reference' => 'ZZ701', 'name' => 'Petit']);
        Product::factory()->inactive()->create(['reference' => 'ZZ702', 'name' => 'Moyen']);

        $this->admin()->get('/modeles?q=petit')->assertSee('ZZ701')->assertDontSee('ZZ702');
        $this->get('/modeles?etat=inactif')->assertSee('ZZ702')->assertDontSee('ZZ701');
        $this->get('/modeles?q=%25')->assertDontSee('ZZ701');
    }

    public function test_errors_go_back_to_the_form_that_was_sent(): void
    {
        $product = Product::factory()->create(['reference' => 'CV009']);

        $html = $this->admin()->followingRedirects()
            ->put("/modeles/{$product->id}", $this->data(['name' => '', '_form' => "product-{$product->id}"]))
            ->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-autoshow'));
        $this->assertSame(1, substr_count($html, 'invalid-feedback'));
        $this->assertStringContainsString("id=\"product-{$product->id}-name-error\"", $html);
    }

    public function test_text_is_escaped(): void
    {
        Product::factory()->create(['name' => '<script>x</script>']);

        $this->admin()->get('/modeles')->assertDontSee('<script>x</script>', false);
    }

    public function test_a_product_used_by_a_lot_cannot_be_deleted(): void
    {
        $lot = Lot::factory()->create();

        $this->admin()->delete("/modeles/{$lot->product_id}")->assertMethodNotAllowed();
        $this->expectException(QueryException::class);
        $lot->product->delete();
    }

    public function test_login_is_required(): void
    {
        $this->get('/modeles')->assertRedirect(route('login'));
        $this->post('/modeles', $this->data())->assertRedirect(route('login'));
        $this->assertDatabaseCount('products', 0);
    }
}
