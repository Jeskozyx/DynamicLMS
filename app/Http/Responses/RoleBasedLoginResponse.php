<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class RoleBasedLoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        $target = $user !== null
            ? route($user->primaryRole()->homeRoute())
            : route('login');

        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false, 'redirect' => $target], 200);
        }

        return new RedirectResponse($target);
    }
}
