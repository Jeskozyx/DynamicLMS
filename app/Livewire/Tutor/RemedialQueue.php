<?php

namespace App\Livewire\Tutor;

use App\Enums\AssignmentSubmissionStatus;
use App\Enums\MasteryStatus;
use App\Enums\RemedialStatus;
use App\Enums\UserRole;
use App\Models\AssignmentSubmission;
use App\Models\Classroom;
use App\Models\LearningMaterial;
use App\Models\RemedialRecommendation;
use App\Models\StudentSkillMastery;
use App\Models\User;
use App\Services\Realtime\LiveSyncService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Antrean Remedial & Pantauan Kelas')]
class RemedialQueue extends Component
{
    public string $statusTab = 'pending';

    public ?int $activeDecisionId = null;

    public string $decisionType = 'approved';

    public ?int $selectedMaterialId = null;

    public string $tutorNote = '';

    public ?string $feedbackBanner = null;

    public string $syncSignature = '';

    public function mount(LiveSyncService $syncService): void
    {
        $user = auth()->user();
        if ($user !== null) {
            $this->syncSignature = $syncService->forTutor($user);
        }
    }

    public function syncLive(LiveSyncService $syncService): void
    {
        $user = auth()->user();
        if ($user === null || $this->activeDecisionId !== null) {
            $this->skipRender();

            return;
        }

        $latest = $syncService->forTutor($user);
        if ($latest === $this->syncSignature) {
            $this->skipRender();

            return;
        }

        $this->syncSignature = $latest;
    }

    public function setStatusTab(string $tab): void
    {
        $this->statusTab = $tab;
        $this->feedbackBanner = null;
    }

    public function startDecision(int $recommendationId, string $decisionType): void
    {
        $recommendation = RemedialRecommendation::query()->findOrFail($recommendationId);
        Gate::authorize('decide', $recommendation);

        $this->activeDecisionId = $recommendation->id;
        $this->decisionType = $decisionType;
        $this->selectedMaterialId = $recommendation->recommended_material_id;
        $this->tutorNote = (string) ($recommendation->tutor_note ?? '');
        $this->resetValidation();
    }

    public function cancelDecision(): void
    {
        $this->activeDecisionId = null;
        $this->selectedMaterialId = null;
        $this->tutorNote = '';
        $this->resetValidation();
    }

    public function submitDecision(): void
    {
        if ($this->activeDecisionId === null) {
            return;
        }

        $rules = [
            'decisionType' => ['required', 'in:approved,adjusted,rejected'],
            'selectedMaterialId' => ['nullable', 'integer', 'exists:learning_materials,id'],
            'tutorNote' => $this->decisionType === 'approved'
                ? ['nullable', 'string', 'max:500']
                : ['required', 'string', 'min:5', 'max:500'],
        ];

        $messages = [
            'tutorNote.required' => 'Tuliskan catatan penyesuaian atau alasan penundaan untuk siswa/log evaluasi.',
            'tutorNote.min' => 'Catatan minimal 5 karakter agar jelas bagi tindak lanjut siswa.',
        ];

        $this->validate($rules, $messages);

        $recommendation = RemedialRecommendation::query()->with(['student', 'skill'])->findOrFail($this->activeDecisionId);
        Gate::authorize('decide', $recommendation);

        $status = RemedialStatus::from($this->decisionType);

        $recommendation->update([
            'status' => $status,
            'tutor_id' => auth()->id(),
            'recommended_material_id' => $this->selectedMaterialId ?: $recommendation->recommended_material_id,
            'tutor_note' => trim($this->tutorNote) !== '' ? trim($this->tutorNote) : null,
            'decided_at' => Carbon::now(),
        ]);

        $this->feedbackBanner = "Keputusan \"{$status->label()}\" untuk {$recommendation->student->name} ({$recommendation->skill->name}) berhasil disimpan.";
        $this->activeDecisionId = null;
        $this->selectedMaterialId = null;
        $this->tutorNote = '';
    }

    public function render(): View
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_if($user === null, 403);

        $isAdmin = $user->hasRole(UserRole::Admin->value);
        $taughtClassroomIds = $isAdmin
            ? Classroom::query()->pluck('id')->all()
            : $user->classrooms()->wherePivot('member_type', 'tutor')->pluck('classrooms.id')->all();

        $taughtStudentIds = Classroom::query()
            ->whereIn('id', $taughtClassroomIds)
            ->with('students:id')
            ->get()
            ->flatMap(static fn (Classroom $classroom) => $classroom->students->pluck('id'))
            ->unique()
            ->all();

        $recommendationsQuery = RemedialRecommendation::query()
            ->whereIn('student_id', $taughtStudentIds)
            ->with(['student.classrooms', 'skill.topic', 'recommendedMaterial', 'tutor'])
            ->latest('created_at');

        if ($this->statusTab === 'pending') {
            $recommendationsQuery->where('status', RemedialStatus::Pending->value);
        } elseif ($this->statusTab === 'decided') {
            $recommendationsQuery->where('status', '!=', RemedialStatus::Pending->value);
        }

        $recommendations = $recommendationsQuery->get();

        $pendingCount = RemedialRecommendation::query()
            ->whereIn('student_id', $taughtStudentIds)
            ->where('status', RemedialStatus::Pending->value)
            ->count();

        $ungradedSubmissions = AssignmentSubmission::query()
            ->whereIn('student_id', $taughtStudentIds)
            ->whereIn('status', [
                AssignmentSubmissionStatus::SubmittedOnTime->value,
                AssignmentSubmissionStatus::SubmittedLate->value,
            ])
            ->with(['student', 'assignment.classroom'])
            ->latest('submitted_at')
            ->get();

        $attentionMasteries = StudentSkillMastery::query()
            ->whereIn('student_id', $taughtStudentIds)
            ->where('status', MasteryStatus::NeedsAttention->value)
            ->with(['student', 'skill.topic'])
            ->orderBy('score')
            ->get();

        $classrooms = Classroom::query()
            ->whereIn('id', $taughtClassroomIds)
            ->withCount(['students', 'tutors'])
            ->orderByDesc('level')
            ->get();

        $materials = LearningMaterial::query()
            ->with('topic')
            ->orderBy('topic_id')
            ->orderBy('sort_order')
            ->get();

        return view('livewire.tutor.remedial-queue', [
            'recommendations' => $recommendations,
            'pendingCount' => $pendingCount,
            'ungradedSubmissions' => $ungradedSubmissions,
            'attentionMasteries' => $attentionMasteries,
            'classrooms' => $classrooms,
            'materials' => $materials,
        ]);
    }
}
