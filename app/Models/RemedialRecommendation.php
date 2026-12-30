<?php

namespace App\Models;

use App\Enums\RemedialStatus;
use Database\Factories\RemedialRecommendationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'skill_id',
    'trigger_session_id',
    'reason_text',
    'recommended_material_id',
    'status',
    'tutor_id',
    'tutor_note',
    'decided_at',
])]
class RemedialRecommendation extends Model
{
    /** @use HasFactory<RemedialRecommendationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => RemedialStatus::class,
            'decided_at' => 'datetime',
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

    public function triggerSession(): BelongsTo
    {
        return $this->belongsTo(PracticeSession::class, 'trigger_session_id');
    }

    public function recommendedMaterial(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'recommended_material_id');
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }
}
