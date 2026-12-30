<?php

namespace App\Livewire\Parent;

use App\Enums\MasteryStatus;
use App\Enums\RemedialStatus;
use App\Models\AssignmentSubmission;
use App\Models\RemedialRecommendation;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Ringkasan Progres Anak')]
class ChildProgressDashboard extends Component
{
    public ?int $selectedChildId = null;

    public function selectChild(int $childId): void
    {
        $this->selectedChildId = $childId;
    }

    public function render(): View
    {
        $parent = auth()->user();
        $children = $parent
            ? $parent->children()->with(['classrooms', 'skillMasteries.skill.topic'])->orderBy('name')->get()
            : collect();

        $activeChild = $this->selectedChildId
            ? $children->firstWhere('id', $this->selectedChildId)
            : $children->first();

        if ($activeChild === null && $children->isNotEmpty()) {
            $activeChild = $children->first();
        }

        $masteries = $activeChild ? $activeChild->skillMasteries->sortBy('score')->values() : collect();

        $summary = [
            'mastered' => $masteries->where('status', MasteryStatus::Mastered)->count(),
            'developing' => $masteries->where('status', MasteryStatus::Developing)->count(),
            'needs_attention' => $masteries->where('status', MasteryStatus::NeedsAttention)->count(),
        ];

        $approvedNotes = $activeChild
            ? RemedialRecommendation::query()
                ->where('student_id', $activeChild->id)
                ->whereIn('status', [RemedialStatus::Approved->value, RemedialStatus::Adjusted->value])
                ->with(['skill.topic', 'recommendedMaterial', 'tutor'])
                ->latest('decided_at')
                ->get()
            : collect();

        $submissions = $activeChild
            ? AssignmentSubmission::query()
                ->where('student_id', $activeChild->id)
                ->with(['assignment.skill'])
                ->latest('submitted_at')
                ->get()
            : collect();

        return view('livewire.parent.child-progress-dashboard', [
            'parent' => $parent,
            'children' => $children,
            'activeChild' => $activeChild,
            'masteries' => $masteries,
            'summary' => $summary,
            'approvedNotes' => $approvedNotes,
            'submissions' => $submissions,
            'masteredThreshold' => (int) config('lms.mastery.mastered_min_score', 75),
        ]);
    }
}
