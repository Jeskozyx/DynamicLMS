<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DevQuickLoginController extends Controller
{
    public function __invoke(Request $request, User $user): RedirectResponse
    {
        abort_unless(app()->isLocal(), 403);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->primaryRole()->homeRoute());
    }
}
