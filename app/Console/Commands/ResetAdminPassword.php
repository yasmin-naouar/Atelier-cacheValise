<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResetAdminPassword extends Command
{
    protected $signature = 'admin:reset-password';

    protected $description = 'Génère un mot de passe temporaire pour le compte administrateur';

    public function handle(ActivityLogger $logger): int
    {
        $user = User::query()->oldest('id')->first();

        if (! $user) {
            $this->error('Aucun compte. Lancez d’abord : php artisan db:seed');

            return self::FAILURE;
        }

        $password = Str::password(16, symbols: false);

        DB::transaction(function () use ($user, $password, $logger) {
            $user->forceFill([
                'password' => $password,
                'must_change_password' => true,
                'remember_token' => Str::random(60),
            ])->save();

            $logger->log('password.reset_from_console', $user);
        });

        $this->info("Compte : {$user->email}");
        $this->info("Mot de passe temporaire : {$password}");

        return self::SUCCESS;
    }
}
