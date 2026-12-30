<?php

namespace App\Models;

use Database\Factories\ClassroomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'level', 'academic_year', 'is_active'])]
class Classroom extends Model
{
    /** @use HasFactory<ClassroomFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('member_type')
            ->withTimestamps();
    }

    public function students(): BelongsToMany
    {
        return $this->members()->wherePivot('member_type', 'student');
    }

    public function tutors(): BelongsToMany
    {
        return $this->members()->wherePivot('member_type', 'tutor');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }
}
