<?php

namespace App\Models;

use App\Enums\DifficultyLevel;
use App\Enums\PracticeMode;
use App\Enums\PracticeSessionStatus;
use Database\Factories\PracticeSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'student_id',
    'skill_id',
    'topic_id',
    'mode',
    'current_level',
    'status',
    'started_at',
    'finished_at',
])]
class PracticeSession extends Model
{
    /** @use HasFactory<PracticeSessionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'mode' => PracticeMode::class,
            'current_level' => DifficultyLevel::class,
            'status' => PracticeSessionStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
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

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuestionAttempt::class, 'session_id');
    }
}
