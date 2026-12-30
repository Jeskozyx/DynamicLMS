<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;

class ClassroomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([UserRole::Admin->value, UserRole::Tutor->value]);
    }

    public function view(User $user, Classroom $classroom): bool
    {
        if ($user->hasRole(UserRole::Admin->value)) {
            return true;
        }

        if ($user->hasRole(UserRole::Tutor->value)) {
            return $classroom->tutors()->where('users.id', $user->id)->exists();
        }

        if ($user->hasRole(UserRole::Student->value)) {
            return $classroom->students()->where('users.id', $user->id)->exists();
        }

        return false;
    }
}
