<?php

namespace App\Models;

use App\Enums\DifficultyLevel;
use Database\Factories\QuestionAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'session_id',
    'student_id',
    'question_id',
    'difficulty_at_attempt',
    'selected_answer_json',
    'is_correct',
    'is_timeout',
    'duration_seconds',
    'answered_at',
])]
class QuestionAttempt extends Model
{
    /** @use HasFactory<QuestionAttemptFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'difficulty_at_attempt' => DifficultyLevel::class,
            'selected_answer_json' => 'array',
            'is_correct' => 'boolean',
            'is_timeout' => 'boolean',
            'duration_seconds' => 'integer',
            'answered_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(PracticeSession::class, 'session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
