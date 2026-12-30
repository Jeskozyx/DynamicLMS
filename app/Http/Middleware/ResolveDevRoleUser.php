<?php

namespace App\Http\Middleware;

use App\Services\DevContext\ActiveUserContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveDevRoleUser
{
    public function __construct(public ActiveUserContext $activeUserContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->activeUserContext->isEnabled() && ! Auth::check()) {
            $user = $this->activeUserContext->resolveUser($request);

            if ($user !== null) {
                Auth::setUser($user);
            }
        }

        return $next($request);
    }
}
