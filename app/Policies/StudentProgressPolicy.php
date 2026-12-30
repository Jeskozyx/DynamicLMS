<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PracticeSession;
use App\Models\User;

class StudentProgressPolicy
{
    public function view(User $user, PracticeSession $session): bool
    {
        return $this->viewStudent($user, $session->student()->firstOrFail());
    }

    public function viewStudent(User $user, User $student): bool
    {
        if ($user->hasRole(UserRole::Admin->value)) {
            return true;
        }

        if ($user->hasRole(UserRole::Student->value)) {
            return $user->id === $student->id;
        }

        if ($user->hasRole(UserRole::Parent->value)) {
            return $user->children()->where('users.id', $student->id)->exists();
        }

        if ($user->hasRole(UserRole::Tutor->value)) {
            return $user->classrooms()
                ->wherePivot('member_type', 'tutor')
                ->whereHas('students', static function ($query) use ($student): void {
                    $query->where('users.id', $student->id);
                })
                ->exists();
        }

        return false;
    }
}
