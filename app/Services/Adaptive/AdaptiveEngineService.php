<?php

namespace App\Services\Adaptive;

use App\Enums\DifficultyLevel;
use App\Enums\MasteryStatus;
use App\Enums\PracticeMode;
use App\Enums\PracticeSessionStatus;
use App\Enums\QuestionType;
use App\Enums\RemedialStatus;
use App\Models\LearningMaterial;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\QuestionAttempt;
use App\Models\RemedialRecommendation;
use App\Models\Skill;
use App\Models\StudentSkillMastery;
use App\Models\User;
use App\Services\Mastery\MasteryService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdaptiveEngineService
{
    public function __construct(public MasteryService $masteryService) {}

    public function startOrResumeSession(User $student, Skill $skill, bool $forceNew = false): PracticeSession
    {
        if (! $forceNew) {
            $existing = PracticeSession::query()
                ->where('student_id', $student->id)
                ->where('skill_id', $skill->id)
                ->where('mode', PracticeMode::Adaptive->value)
                ->where('status', PracticeSessionStatus::InProgress->value)
                ->latest('id')
                ->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        $initialLevel = DifficultyLevel::from((string) config('lms.adaptive.initial_level', 'medium'));

        if ((bool) config('lms.adaptive.sync_start_level_from_profile', false)) {
            $mastery = StudentSkillMastery::query()
                ->where('student_id', $student->id)
                ->where('skill_id', $skill->id)
                ->first();

            if ($mastery !== null && $mastery->total_attempts > 0) {
                $initialLevel = match ($mastery->status) {
                    MasteryStatus::Mastered => DifficultyLevel::Hard,
                    MasteryStatus::Developing => DifficultyLevel::Medium,
                    MasteryStatus::NeedsAttention => DifficultyLevel::Easy,
                };
            }
        }

        return PracticeSession::query()->create([
            'student_id' => $student->id,
            'skill_id' => $skill->id,
            'topic_id' => $skill->topic_id,
            'mode' => PracticeMode::Adaptive,
            'current_level' => $initialLevel,
            'status' => PracticeSessionStatus::InProgress,
            'started_at' => Carbon::now(),
        ]);
    }

    public function nextQuestion(PracticeSession $session): ?Question
    {
        if ($session->status !== PracticeSessionStatus::InProgress) {
            return null;
        }

        $answeredIds = $session->attempts()->pluck('question_id')->all();
        $targetLevel = $session->current_level;

        $exactMatch = $this->findSkillQuestion($session->skill_id, $targetLevel, $answeredIds);

        if ($exactMatch !== null) {
            return $exactMatch;
        }

        // Fallback to same topic at exact target difficulty so adaptive streaks can complete even with small skill pools.
        if ($session->topic_id !== null) {
            $topicSameLevel = $this->findTopicQuestion($session->topic_id, $targetLevel, $answeredIds);

            if ($topicSameLevel !== null) {
                return $topicSameLevel;
            }
        }

        foreach ($this->fallbackLevels($targetLevel) as $fallbackLevel) {
            $skillFallback = $this->findSkillQuestion($session->skill_id, $fallbackLevel, $answeredIds);

            if ($skillFallback !== null) {
                return $skillFallback;
            }
        }

        return null;
    }

    public function evaluateAnswer(Question $question, mixed $selectedAnswer): bool
    {
        $options = $question->relationLoaded('options')
            ? $question->options
            : $question->options()->get();

        if ($question->type === QuestionType::Mcq) {
            $selectedLabel = is_string($selectedAnswer)
                ? trim($selectedAnswer)
                : (is_array($selectedAnswer) ? trim((string) ($selectedAnswer['label'] ?? '')) : '');

            if ($selectedLabel === '') {
                return false;
            }

            $matched = $options->firstWhere('label', $selectedLabel);

            return $matched !== null && (bool) $matched->is_correct;
        }

        if ($question->type === QuestionType::TrueFalseMatrix) {
            if (! is_array($selectedAnswer) || $options->isEmpty()) {
                return false;
            }

            foreach ($options as $option) {
                if (! array_key_exists($option->label, $selectedAnswer)) {
                    return false;
                }

                $submitted = filter_var($selectedAnswer[$option->label], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

                if ($submitted === null || $submitted !== (bool) $option->is_correct) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }

    /**
     * @return array{
     *   attempt: QuestionAttempt,
     *   is_correct: bool,
     *   is_timeout: bool,
     *   previous_level: DifficultyLevel,
     *   next_level: DifficultyLevel,
     *   session_status: PracticeSessionStatus,
     *   transition_reason: string,
     *   mastery: ?StudentSkillMastery,
     *   streak_at_level: int,
     *   total_wrong: int,
     *   remedial_created: bool
     * }
     */
    public function recordAttempt(
        PracticeSession $session,
        Question $question,
        mixed $selectedAnswer,
        int $durationSeconds,
        bool $isTimeout = false,
    ): array {
        return DB::transaction(function () use ($session, $question, $selectedAnswer, $durationSeconds, $isTimeout): array {
            $previousLevel = $session->current_level;
            $isCorrect = $isTimeout ? false : $this->evaluateAnswer($question, $selectedAnswer);

            $storedAnswer = $isTimeout
                ? ['timeout' => true]
                : ($question->type === QuestionType::Mcq
                    ? ['label' => is_array($selectedAnswer) ? ($selectedAnswer['label'] ?? null) : $selectedAnswer]
                    : ['statements' => is_array($selectedAnswer) ? $selectedAnswer : []]);

            $attempt = QuestionAttempt::query()->create([
                'session_id' => $session->id,
                'student_id' => $session->student_id,
                'question_id' => $question->id,
                'difficulty_at_attempt' => $previousLevel,
                'selected_answer_json' => $storedAnswer,
                'is_correct' => $isCorrect,
                'is_timeout' => $isTimeout,
                'duration_seconds' => max(0, $durationSeconds),
                'answered_at' => Carbon::now(),
            ]);

            $attempts = $session->attempts()->orderBy('id')->get();
            $totalWrong = $attempts->where('is_correct', false)->count();
            $streakAtLevel = $this->trailingStreakAtLevel($attempts, $previousLevel, true);
            $wrongStreakAtLevel = $this->trailingStreakAtLevel($attempts, $previousLevel, false);

            $promoteToMedium = (int) config('lms.adaptive.promote_to_medium_streak', 2);
            $promoteToHard = (int) config('lms.adaptive.promote_to_hard_streak', 3);
            $masterAtHard = (int) config('lms.adaptive.master_at_hard_streak', 4);
            $demoteOnWrong = (int) config('lms.adaptive.demote_on_wrong_count', 1);
            $demoteMode = (string) config('lms.adaptive.demote_mode', 'stepwise');
            $stopWrong = (int) config('lms.adaptive.stop_for_remedial_wrong_count', 6);

            $nextLevel = $previousLevel;
            $newStatus = PracticeSessionStatus::InProgress;
            $transitionReason = '';

            if ($totalWrong >= $stopWrong) {
                $newStatus = PracticeSessionStatus::NeedsRemedial;
                $transitionReason = "Batas {$stopWrong} kesalahan pada sesi tercapai. Sesi dihentikan otomatis dan draf rekomendasi remedial dikirim ke antrean Tutor.";
            } elseif ($isCorrect) {
                if ($previousLevel === DifficultyLevel::Easy && $streakAtLevel >= $promoteToMedium) {
                    $nextLevel = DifficultyLevel::Medium;
                    $transitionReason = "{$promoteToMedium} jawaban benar beruntun di level Mudah terpenuhi: naik ke level Sedang.";
                } elseif ($previousLevel === DifficultyLevel::Medium && $streakAtLevel >= $promoteToHard) {
                    $nextLevel = DifficultyLevel::Hard;
                    $transitionReason = "{$promoteToHard} jawaban benar beruntun di level Sedang terpenuhi: naik ke level Sulit.";
                } elseif ($previousLevel === DifficultyLevel::Hard && $streakAtLevel >= $masterAtHard) {
                    $newStatus = PracticeSessionStatus::Mastered;
                    $transitionReason = "{$masterAtHard} jawaban benar beruntun di level Sulit terpenuhi: keterampilan dinyatakan Tuntas pada sesi ini.";
                } else {
                    $target = match ($previousLevel) {
                        DifficultyLevel::Easy => $promoteToMedium,
                        DifficultyLevel::Medium => $promoteToHard,
                        DifficultyLevel::Hard => $masterAtHard,
                    };
                    $transitionReason = "Jawaban tepat. Capaian saat ini {$streakAtLevel} dari {$target} benar beruntun di level {$previousLevel->label()}.";
                }
            } else {
                $prefix = $isTimeout ? 'Waktu habis (dihitung keliru)' : 'Jawaban belum tepat';

                if ($wrongStreakAtLevel >= $demoteOnWrong && $previousLevel === DifficultyLevel::Hard) {
                    if ($demoteMode === 'direct_to_easy') {
                        $nextLevel = DifficultyLevel::Easy;
                        $transitionReason = "{$prefix} di level Sulit: langsung turun ke level Mudah untuk penguatan konsep dasar.";
                    } else {
                        $nextLevel = DifficultyLevel::Medium;
                        $transitionReason = "{$prefix} di level Sulit: turun ke level Sedang untuk stabilisasi pemahaman.";
                    }
                } elseif ($wrongStreakAtLevel >= $demoteOnWrong && $previousLevel === DifficultyLevel::Medium) {
                    $nextLevel = DifficultyLevel::Easy;
                    $transitionReason = "{$prefix} di level Sedang: turun ke level Mudah untuk penguatan konsep dasar.";
                } elseif ($previousLevel !== DifficultyLevel::Easy) {
                    $transitionReason = "{$prefix} di level {$previousLevel->label()} ({$wrongStreakAtLevel} dari {$demoteOnWrong} batas turun level; {$totalWrong} dari {$stopWrong} batas remedial).";
                } else {
                    $transitionReason = "{$prefix} di level Mudah. Tetap di level Mudah ({$totalWrong} dari {$stopWrong} batas kesalahan remedial).";
                }
            }

            $session->current_level = $nextLevel;
            $session->status = $newStatus;
            if ($newStatus !== PracticeSessionStatus::InProgress) {
                $session->finished_at = Carbon::now();
            }
            $session->save();

            $student = $session->student()->firstOrFail();
            $primarySkill = $session->skill()->first();
            $mastery = null;

            $relatedSkills = $question->skills()->get();
            if ($primarySkill !== null && ! $relatedSkills->contains('id', $primarySkill->id)) {
                $relatedSkills->push($primarySkill);
            }

            foreach ($relatedSkills as $skill) {
                $computed = $this->masteryService->recalculateForStudentSkill($student, $skill);
                if ($primarySkill !== null && $skill->id === $primarySkill->id) {
                    $mastery = $computed;
                }
            }

            $remedialCreated = false;
            if ($primarySkill !== null && $mastery !== null) {
                $remedialCreated = $this->createPendingRemedialIfTriggered($session, $primarySkill, $mastery, $totalWrong);
            }

            $meta = is_array($mastery?->calculation_meta_json) ? $mastery->calculation_meta_json : [];

            return [
                'attempt' => $attempt,
                'is_correct' => $isCorrect,
                'is_timeout' => $isTimeout,
                'previous_level' => $previousLevel,
                'next_level' => $nextLevel,
                'session_status' => $newStatus,
                'transition_reason' => $transitionReason,
                'mastery' => $mastery,
                'previous_mastery_score' => isset($meta['previous_score']) ? (float) $meta['previous_score'] : null,
                'mastery_delta' => isset($meta['score_delta']) ? (float) $meta['score_delta'] : null,
                'streak_at_level' => $streakAtLevel,
                'total_wrong' => $totalWrong,
                'remedial_created' => $remedialCreated,
            ];
        });
    }

    public function completeIfPoolExhausted(PracticeSession $session): bool
    {
        if ($session->status !== PracticeSessionStatus::InProgress) {
            return false;
        }

        if ($this->nextQuestion($session) !== null) {
            return false;
        }

        $session->update([
            'status' => PracticeSessionStatus::Completed,
            'finished_at' => Carbon::now(),
        ]);

        if ($session->skill !== null) {
            $mastery = $this->masteryService->recalculateForStudentSkill($session->student, $session->skill);
            $totalWrong = $session->attempts()->where('is_correct', false)->count();
            $this->createPendingRemedialIfTriggered($session, $session->skill, $mastery, $totalWrong);
        }

        return true;
    }

    private function createPendingRemedialIfTriggered(
        PracticeSession $session,
        Skill $skill,
        StudentSkillMastery $mastery,
        int $totalWrong,
    ): bool {
        $hitStopLimit = $session->status === PracticeSessionStatus::NeedsRemedial;
        $finishedBelowThreshold = $session->status !== PracticeSessionStatus::InProgress
            && $mastery->status === MasteryStatus::NeedsAttention
            && $mastery->total_attempts >= 3;

        if (! $hitStopLimit && ! $finishedBelowThreshold) {
            return false;
        }

        $alreadyPending = RemedialRecommendation::query()
            ->where('student_id', $session->student_id)
            ->where('skill_id', $skill->id)
            ->where('status', RemedialStatus::Pending->value)
            ->exists();

        if ($alreadyPending) {
            return false;
        }

        $recommendedMaterial = LearningMaterial::query()
            ->where('skill_id', $skill->id)
            ->orWhere('topic_id', $skill->topic_id)
            ->orderByRaw('CASE WHEN skill_id = ? THEN 0 ELSE 1 END', [$skill->id])
            ->orderBy('sort_order')
            ->first();

        $scoreDisplay = number_format($mastery->score, 0);
        $reason = $hitStopLimit
            ? "Sesi latihan adaptif berhenti otomatis setelah {$totalWrong} kesalahan pada {$skill->name}; skor penguasaan saat ini {$scoreDisplay}% (Perlu Perhatian)."
            : "Skor penguasaan {$scoreDisplay}% (Perlu Perhatian) setelah {$mastery->total_attempts} percobaan pada {$skill->name}.";

        RemedialRecommendation::query()->create([
            'student_id' => $session->student_id,
            'skill_id' => $skill->id,
            'trigger_session_id' => $session->id,
            'reason_text' => $reason,
            'recommended_material_id' => $recommendedMaterial?->id,
            'status' => RemedialStatus::Pending,
        ]);

        return true;
    }

    /**
     * @param  list<int>  $excludedIds
     */
    private function findSkillQuestion(?int $skillId, DifficultyLevel $level, array $excludedIds): ?Question
    {
        if ($skillId === null) {
            return null;
        }

        return Question::query()
            ->where('questions.is_active', true)
            ->where('questions.difficulty', $level->value)
            ->when($excludedIds !== [], static function ($query) use ($excludedIds): void {
                $query->whereNotIn('questions.id', $excludedIds);
            })
            ->whereHas('skills', static function ($query) use ($skillId): void {
                $query->where('skills.id', $skillId);
            })
            ->with(['options', 'skills.topic'])
            ->orderBy('questions.id')
            ->first();
    }

    /**
     * @param  list<int>  $excludedIds
     */
    private function findTopicQuestion(int $topicId, DifficultyLevel $level, array $excludedIds): ?Question
    {
        return Question::query()
            ->where('questions.is_active', true)
            ->where('questions.difficulty', $level->value)
            ->when($excludedIds !== [], static function ($query) use ($excludedIds): void {
                $query->whereNotIn('questions.id', $excludedIds);
            })
            ->whereHas('skills', static function ($query) use ($topicId): void {
                $query->where('skills.topic_id', $topicId);
            })
            ->with(['options', 'skills.topic'])
            ->orderBy('questions.id')
            ->first();
    }

    /**
     * @return list<DifficultyLevel>
     */
    private function fallbackLevels(DifficultyLevel $current): array
    {
        return match ($current) {
            DifficultyLevel::Easy => [DifficultyLevel::Medium, DifficultyLevel::Hard],
            DifficultyLevel::Medium => [DifficultyLevel::Easy, DifficultyLevel::Hard],
            DifficultyLevel::Hard => [DifficultyLevel::Medium, DifficultyLevel::Easy],
        };
    }

    /**
     * @param  Collection<int, QuestionAttempt>  $attempts
     */
    private function trailingStreakAtLevel(Collection $attempts, DifficultyLevel $level, bool $expectedOutcome): int
    {
        $streak = 0;

        foreach ($attempts->reverse() as $attempt) {
            if ($attempt->difficulty_at_attempt !== $level || $attempt->is_correct !== $expectedOutcome) {
                break;
            }
            $streak++;
        }

        return $streak;
    }
}
