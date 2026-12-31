<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'role', 'student_code', 'avatar_path', 'avatar_meta_json', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'avatar_meta_json' => 'array',
        ];
    }

    public function primaryRole(): UserRole
    {
        foreach (UserRole::cases() as $roleCase) {
            if ($this->hasRole($roleCase->value)) {
                return $roleCase;
            }
        }

        return $this->role instanceof UserRole ? $this->role : UserRole::Student;
    }

    public function classrooms(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class)
            ->withPivot('member_type')
            ->withTimestamps();
    }

    public function children(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'parent_student', 'parent_id', 'student_id')
            ->withPivot('relationship_label')
            ->withTimestamps();
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'parent_student', 'student_id', 'parent_id')
            ->withPivot('relationship_label')
            ->withTimestamps();
    }

    public function skillMasteries(): HasMany
    {
        return $this->hasMany(StudentSkillMastery::class, 'student_id');
    }

    public function practiceSessions(): HasMany
    {
        return $this->hasMany(PracticeSession::class, 'student_id');
    }

    public function questionAttempts(): HasMany
    {
        return $this->hasMany(QuestionAttempt::class, 'student_id');
    }

    public function remedialRecommendations(): HasMany
    {
        return $this->hasMany(RemedialRecommendation::class, 'student_id');
    }

    public function assignmentSubmissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class, 'student_id');
    }

    public function materialProgress(): HasMany
    {
        return $this->hasMany(MaterialProgress::class, 'student_id');
    }
}
