<?php

namespace App\Services\Mastery;

use App\Models\QuestionAttempt;
use App\Models\Skill;
use App\Models\StudentSkillMastery;
use App\Models\User;

class MasteryService
{
    public function __construct(public MasteryCalculatorInterface $calculator) {}

    public function recalculateForStudentSkill(User $student, Skill $skill): StudentSkillMastery
    {
        $attempts = QuestionAttempt::query()
            ->where('student_id', $student->id)
            ->whereHas('question.skills', static function ($query) use ($skill): void {
                $query->where('skills.id', $skill->id);
            })
            ->orderBy('answered_at')
            ->get();

        $result = $this->calculator->calculate($attempts);
        $lastAttempt = $attempts->last();

        $existing = StudentSkillMastery::query()
            ->where('student_id', $student->id)
            ->where('skill_id', $skill->id)
            ->first();

        $previousScore = $existing !== null ? (float) $existing->score : null;
        $scoreDelta = $previousScore !== null ? round($result['score'] - $previousScore, 2) : null;

        $meta = array_merge($result['meta'], [
            'previous_score' => $previousScore,
            'score_delta' => $scoreDelta,
        ]);

        return StudentSkillMastery::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'skill_id' => $skill->id,
            ],
            [
                'score' => $result['score'],
                'status' => $result['status'],
                'total_attempts' => $result['total_attempts'],
                'last_assessed_at' => $lastAttempt?->answered_at,
                'calculation_meta_json' => $meta,
            ]
        );
    }

    public function recalculateAllForStudent(User $student): void
    {
        $skillIds = Skill::query()
            ->whereHas('questions.attempts', static function ($query) use ($student): void {
                $query->where('student_id', $student->id);
            })
            ->pluck('id');

        Skill::query()
            ->whereIn('id', $skillIds)
            ->get()
            ->each(fn (Skill $skill): StudentSkillMastery => $this->recalculateForStudentSkill($student, $skill));
    }
}
