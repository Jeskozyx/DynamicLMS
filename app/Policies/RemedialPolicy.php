<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\RemedialRecommendation;
use App\Models\User;

class RemedialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([UserRole::Admin->value, UserRole::Tutor->value]);
    }

    public function decide(User $user, RemedialRecommendation $recommendation): bool
    {
        if ($user->hasRole(UserRole::Admin->value)) {
            return true;
        }

        if (! $user->hasRole(UserRole::Tutor->value)) {
            return false;
        }

        return $user->classrooms()
            ->wherePivot('member_type', 'tutor')
            ->whereHas('students', static function ($query) use ($recommendation): void {
                $query->where('users.id', $recommendation->student_id);
            })
            ->exists();
    }
}
