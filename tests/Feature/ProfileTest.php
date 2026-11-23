<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')->assertOk();
    }

    public function test_profile_can_be_updated_and_is_recorded(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'Nouveau nom', 'email' => 'nouveau@example.com'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('nouveau@example.com', $user->refresh()->email);
        $this->assertDatabaseHas('activity_logs', ['action' => 'profile.updated']);
    }

    public function test_the_only_account_cannot_be_deleted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertMethodNotAllowed();

        $this->assertModelExists($user);
    }
}
