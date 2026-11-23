<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function update(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed', 'different:current_password'],
        ]);

        $user = $request->user();
        $wasForced = $user->must_change_password;

        DB::transaction(function () use ($user, $validated, $logger) {
            $user->forceFill([
                'password' => $validated['password'],
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ])->save();

            $logger->log('password.updated', $user);
        });

        return redirect()
            ->route($wasForced ? 'dashboard' : 'profile.edit')
            ->with('success', 'Mot de passe modifié.');
    }
}
