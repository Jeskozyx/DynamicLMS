<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DevContext\ActiveUserContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DevRoleSwitchController extends Controller
{
    public function __invoke(Request $request, ActiveUserContext $activeUserContext): RedirectResponse
    {
        abort_unless($activeUserContext->isEnabled(), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::query()->findOrFail($validated['user_id']);
        $activeUserContext->switchToUser($request, $user);

        return redirect()->route($user->role->homeRoute());
    }
}
