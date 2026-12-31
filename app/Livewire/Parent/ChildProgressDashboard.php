<?php

namespace App\Livewire\Parent;

use App\Enums\MasteryStatus;
use App\Enums\RemedialStatus;
use App\Models\AssignmentSubmission;
use App\Models\PracticeSession;
use App\Models\RemedialRecommendation;
use App\Models\Topic;
use App\Services\Mastery\StudentProfileService;
use App\Services\Realtime\LiveSyncService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Ringkasan Progres Anak')]
class ChildProgressDashboard extends Component
{
    public ?int $selectedChildId = null;

    public bool $showTrendTable = false;

    public string $selectedTopicCode = 'all';

    public string $syncSignature = '';

    public function mount(LiveSyncService $syncService): void
    {
        $parent = auth()->user();
        if ($parent !== null) {
            $this->syncSignature = $syncService->forParent($parent, $this->selectedChildId);
        }
    }

    public function syncLive(LiveSyncService $syncService): void
    {
        $parent = auth()->user();
        if ($parent === null) {
            $this->skipRender();

            return;
        }

        $latest = $syncService->forParent($parent, $this->selectedChildId);
        if ($latest === $this->syncSignature) {
            $this->skipRender();

            return;
        }

        $this->syncSignature = $latest;
    }

    public function selectChild(int $childId, LiveSyncService $syncService): void
    {
        $parent = auth()->user();
        abort_if($parent === null, 403);

        $allowed = $parent->children()->where('users.id', $childId)->exists();
        abort_unless($allowed, 403);

        $this->selectedChildId = $childId;
        $this->selectedTopicCode = 'all';
        $this->syncSignature = $syncService->forParent($parent, $childId);
    }

    public function toggleTrendView(): void
    {
        $this->showTrendTable = ! $this->showTrendTable;
    }

    public function render(StudentProfileService $profileService): View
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

        $childProfile = $activeChild ? $profileService->buildFor($activeChild) : null;

        $allMasteries = $activeChild ? $activeChild->skillMasteries->sortBy('score')->values() : collect();
        $masteries = $allMasteries
            ->when($this->selectedTopicCode !== 'all', fn ($items) => $items
                ->filter(fn ($m): bool => $m->skill?->topic?->code === $this->selectedTopicCode)
                ->values());

        $topics = Topic::query()->orderBy('sort_order')->get();

        $summary = [
            'mastered' => $allMasteries->where('status', MasteryStatus::Mastered)->count(),
            'developing' => $allMasteries->where('status', MasteryStatus::Developing)->count(),
            'needs_attention' => $allMasteries->where('status', MasteryStatus::NeedsAttention)->count(),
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

        $trendPoints = collect();
        if ($activeChild !== null) {
            $sessions = PracticeSession::query()
                ->where('student_id', $activeChild->id)
                ->with(['attempts', 'skill'])
                ->orderBy('started_at')
                ->orderBy('id')
                ->limit(8)
                ->get()
                ->filter(static fn (PracticeSession $session): bool => $session->attempts->isNotEmpty())
                ->values();

            $count = $sessions->count();
            $trendPoints = $sessions->map(static function (PracticeSession $session, int $index) use ($count): array {
                $total = $session->attempts->count();
                $correct = $session->attempts->where('is_correct', true)->count();
                $accuracy = $total > 0 ? round(($correct / $total) * 100) : 0;

                // Plot within x=[56..560], y=[24..180] (top 100% -> 24, bottom 0% -> 180)
                $x = $count > 1 ? round(56 + ($index * (504 / ($count - 1))), 1) : 308.0;
                $y = round(180 - ($accuracy * 1.56), 1);

                return [
                    'label' => ($session->finished_at ?? $session->started_at)?->format('d M') ?? 'Sesi '.($index + 1),
                    'skill_name' => $session->skill?->name ?? 'Latihan Mandiri',
                    'accuracy' => (int) $accuracy,
                    'correct' => $correct,
                    'total' => $total,
                    'x' => $x,
                    'y' => $y,
                ];
            });
        }

        return view('livewire.parent.child-progress-dashboard', [
            'parent' => $parent,
            'children' => $children,
            'activeChild' => $activeChild,
            'childProfile' => $childProfile,
            'topics' => $topics,
            'masteries' => $masteries,
            'summary' => $summary,
            'approvedNotes' => $approvedNotes,
            'submissions' => $submissions,
            'trendPoints' => $trendPoints,
            'masteredThreshold' => (int) config('lms.mastery.mastered_min_score', 75),
        ]);
    }
}
