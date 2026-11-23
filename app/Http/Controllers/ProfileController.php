<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $request, $logger) {
            $before = $user->only(['name', 'email']);
            $user->update($request->validated());

            if ($user->wasChanged()) {
                $logger->log('profile.updated', $user, ['before' => $before, 'after' => $user->only(['name', 'email'])]);
            }
        });

        return redirect()->route('profile.edit')->with('success', 'Profil mis à jour.');
    }
}
