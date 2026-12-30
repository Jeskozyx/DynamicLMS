<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\RoleBasedLoginResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LoginResponse::class, RoleBasedLoginResponse::class);
    }

    public function boot(): void
    {
        Fortify::loginView(function (): View {
            $quickLoginUsers = app()->isLocal()
                ? User::query()->with('roles')->orderBy('id')->get()
                : collect();

            return view('auth.login', [
                'quickLoginUsers' => $quickLoginUsers,
            ]);
        });

        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(10)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });
    }
}
