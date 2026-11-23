<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['admin' => ['name' => 'Admin', 'email' => 'Admin@example.com', 'password' => 'initial-passe-1']]);
    }

    public function test_seeder_creates_exactly_one_admin(): void
    {
        $this->seed(AdminUserSeeder::class);
        config(['admin.password' => 'autre-passe-2']);
        $this->seed(AdminUserSeeder::class);

        $user = User::sole();
        $this->assertSame('admin@example.com', $user->email);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(Hash::check('initial-passe-1', $user->password));
    }

    public function test_seeder_refuses_a_missing_password(): void
    {
        config(['admin.password' => '']);
        $this->expectException(RuntimeException::class);

        $this->seed(AdminUserSeeder::class);
    }

    public function test_lost_password_can_be_reset_from_the_console(): void
    {
        $user = User::factory()->create();

        $this->artisan('admin:reset-password')->assertSuccessful();

        $this->assertFalse(Hash::check('password', $user->refresh()->password));
        $this->assertTrue($user->must_change_password);
        $this->assertDatabaseHas('activity_logs', ['action' => 'password.reset_from_console']);
    }

    public function test_history_cannot_be_modified_or_deleted(): void
    {
        $log = app(ActivityLogger::class)->log('test');

        foreach ([fn () => $log->update(['action' => 'x']), fn () => $log->delete()] as $attempt) {
            try {
                $attempt();
                $this->fail('History was changed.');
            } catch (LogicException) {
                $this->assertSame('test', ActivityLog::sole()->action);
            }
        }
    }
}
