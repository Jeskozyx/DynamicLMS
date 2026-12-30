<?php

namespace App\Livewire\Student;

use App\Enums\MasteryStatus;
use App\Enums\RemedialStatus;
use App\Models\RemedialRecommendation;
use App\Models\Subject;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Beranda & Skill Map')]
class SkillMapOverview extends Component
{
    public string $statusFilter = 'all';

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = $status;
    }

    public function render(): View
    {
        $student = auth()->user();

        $subjects = Subject::query()
            ->with([
                'topics.skills.prerequisites',
                'topics.skills.learningMaterials',
            ])
            ->orderBy('name')
            ->get();

        $masteries = $student
            ? $student->skillMasteries()->with('skill')->get()->keyBy('skill_id')
            : collect();

        $approvedRemedials = $student
            ? RemedialRecommendation::query()
                ->where('student_id', $student->id)
                ->whereIn('status', [RemedialStatus::Approved->value, RemedialStatus::Adjusted->value])
                ->with(['skill.topic', 'recommendedMaterial', 'tutor'])
                ->latest('decided_at')
                ->get()
            : collect();

        $allSkills = $subjects->flatMap(static fn (Subject $subject) => $subject->topics->flatMap->skills);

        $prioritySkill = $allSkills
            ->sortBy(static function ($skill) use ($masteries): float {
                $mastery = $masteries->get($skill->id);

                return $mastery ? $mastery->score : -1.0;
            })
            ->first();

        $summary = [
            'mastered' => $masteries->where('status', MasteryStatus::Mastered)->count(),
            'developing' => $masteries->where('status', MasteryStatus::Developing)->count(),
            'needs_attention' => $masteries->where('status', MasteryStatus::NeedsAttention)->count(),
            'total_skills' => $allSkills->count(),
        ];

        $classrooms = $student ? $student->classrooms()->get() : collect();

        return view('livewire.student.skill-map-overview', [
            'student' => $student,
            'classrooms' => $classrooms,
            'subjects' => $subjects,
            'masteries' => $masteries,
            'approvedRemedials' => $approvedRemedials,
            'prioritySkill' => $prioritySkill,
            'summary' => $summary,
            'masteredThreshold' => (int) config('lms.mastery.mastered_min_score', 75),
        ]);
    }
}
