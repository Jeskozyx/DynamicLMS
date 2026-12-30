<?php

namespace App\Models;

use App\Enums\DifficultyLevel;
use App\Enums\QuestionSource;
use App\Enums\QuestionType;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'subject_id',
    'source',
    'external_id',
    'synced_at',
    'type',
    'difficulty',
    'passage_text',
    'stem',
    'image_path',
    'time_limit_seconds',
    'key_concept',
    'solution_steps',
    'quick_trick',
    'is_active',
])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'source' => QuestionSource::class,
            'type' => QuestionType::class,
            'difficulty' => DifficultyLevel::class,
            'synced_at' => 'datetime',
            'time_limit_seconds' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'question_skill')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuestionAttempt::class);
    }
}
