<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk()->assertSee('Se connecter');
    }

    public function test_admin_can_log_in_and_it_is_recorded(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'user_id' => $user->id]);
        $this->assertDatabaseCount('activity_logs', 1);
    }

    public function test_wrong_password_is_rejected_in_french_and_recorded(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Adresse e-mail ou mot de passe incorrect.']);

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.failed']);
        $this->assertStringNotContainsString('wrong', (string) DB::table('activity_logs')->value('details'));
    }

    public function test_login_is_blocked_after_five_failures(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $ignored) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    #[DataProvider('protectedPages')]
    public function test_pages_require_authentication(string $uri): void
    {
        $this->get($uri)->assertRedirect(route('login'));
    }

    public static function protectedPages(): array
    {
        return [['/dashboard'], ['/profile']];
    }

    #[DataProvider('removedPages')]
    public function test_registration_and_email_reset_do_not_exist(string $uri): void
    {
        $this->get($uri)->assertNotFound();
        $this->post($uri)->assertNotFound();
    }

    public static function removedPages(): array
    {
        return [['/register'], ['/forgot-password'], ['/reset-password']];
    }
}
