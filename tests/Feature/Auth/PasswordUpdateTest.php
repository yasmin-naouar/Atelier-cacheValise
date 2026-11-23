<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function change(User $user, array $data = [])
    {
        return $this->actingAs($user)->from('/profile')->put('/password', $data + [
            'current_password' => 'password',
            'password' => 'nouveau-passe-1',
            'password_confirmation' => 'nouveau-passe-1',
        ]);
    }

    public function test_password_can_be_updated_and_is_recorded(): void
    {
        $user = User::factory()->create();

        $this->change($user)->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('nouveau-passe-1', $user->refresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'password.updated', 'user_id' => $user->id, 'details' => null]);
    }

    public function test_current_password_must_be_correct(): void
    {
        $user = User::factory()->create();

        $this->change($user, ['current_password' => 'faux'])->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_weak_password_is_rejected(): void
    {
        $this->change(User::factory()->create(), ['password' => 'court1', 'password_confirmation' => 'court1'])
            ->assertSessionHasErrorsIn('updatePassword', 'password');
    }

    public function test_initial_password_must_be_changed_before_using_the_app(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['must_change_password' => true])->save();

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('profile.edit'));
        $this->get('/profile')->assertOk()->assertSee('Choisissez un nouveau mot de passe');

        $this->change($user)->assertRedirect(route('dashboard'));

        $this->assertFalse($user->refresh()->must_change_password);
        $this->get('/dashboard')->assertOk();
    }

    public function test_initial_password_cannot_be_kept(): void
    {
        $user = User::factory()->create(['password' => 'initial-passe-1']);
        $user->forceFill(['must_change_password' => true])->save();

        $this->change($user, [
            'current_password' => 'initial-passe-1',
            'password' => 'initial-passe-1',
            'password_confirmation' => 'initial-passe-1',
        ])->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->assertTrue($user->refresh()->must_change_password);
    }
}
