<?php

namespace App\Models;

use App\Enums\MasteryStatus;
use Database\Factories\StudentSkillMasteryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'skill_id',
    'score',
    'status',
    'total_attempts',
    'last_assessed_at',
    'calculation_meta_json',
])]
class StudentSkillMastery extends Model
{
    /** @use HasFactory<StudentSkillMasteryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'status' => MasteryStatus::class,
            'total_attempts' => 'integer',
            'last_assessed_at' => 'datetime',
            'calculation_meta_json' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}
