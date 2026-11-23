<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Creates the only account. Running it again never touches an existing one.
     */
    public function run(): void
    {
        if (User::query()->exists()) {
            $this->command?->info('Le compte administrateur existe déjà.');

            return;
        }

        $email = config('admin.email');
        $password = config('admin.password');

        if (blank($email) || strlen((string) $password) < 10) {
            throw new RuntimeException('Définissez ADMIN_EMAIL et ADMIN_PASSWORD (10 caractères minimum) dans .env.');
        }

        (new User)->forceFill([
            'name' => config('admin.name'),
            'email' => strtolower($email),
            'password' => $password,
            'email_verified_at' => now(),
            'must_change_password' => true,
        ])->save();
    }
}
