<?php

namespace App\Services\DevContext;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ActiveUserContext
{
    public function isEnabled(): bool
    {
        return (bool) config('lms.dev_role_switcher.enabled', false);
    }

    public function sessionKey(): string
    {
        return (string) config('lms.dev_role_switcher.session_key', 'dev_user_id');
    }

    public function resolveUser(Request $request): ?User
    {
        if (! $this->isEnabled()) {
            return $request->user();
        }

        $selectedId = $request->session()->get($this->sessionKey());

        if ($selectedId !== null) {
            $selected = User::query()->find($selectedId);

            if ($selected !== null) {
                return $selected;
            }
        }

        $defaultUser = User::query()
            ->where('role', UserRole::Student->value)
            ->orderBy('id')
            ->first()
            ?? User::query()->orderBy('id')->first();

        if ($defaultUser !== null) {
            $request->session()->put($this->sessionKey(), $defaultUser->id);
        }

        return $defaultUser;
    }

    public function switchToUser(Request $request, User $user): void
    {
        $request->session()->put($this->sessionKey(), $user->id);
    }

    /**
     * One representative account per core role plus additional accounts for local testing.
     *
     * @return Collection<int, User>
     */
    public function switchableUsers(): Collection
    {
        $roleOrder = [
            UserRole::Admin->value => 1,
            UserRole::Tutor->value => 2,
            UserRole::Student->value => 3,
            UserRole::Parent->value => 4,
        ];

        return User::query()
            ->orderBy('id')
            ->get()
            ->sortBy(static fn (User $user): int => ($roleOrder[$user->role->value] ?? 99) * 1000 + $user->id)
            ->values();
    }
}
