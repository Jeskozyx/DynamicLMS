<?php

namespace App\Livewire\Tutor;

use App\Enums\MasteryStatus;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\Skill;
use App\Models\Subject;
use App\Models\User;
use App\Services\Mastery\StudentProfileService;
use App\Services\Realtime\LiveSyncService;
use App\Services\Settings\LmsSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pantauan Kelas ELC')]
class ClassDashboard extends Component
{
    public ?int $selectedClassroomId = null;

    public string $selectedTopicCode = 'with_questions';

    public string $search = '';

    public bool $onlyNeedsAttention = false;

    public ?int $inspectedStudentId = null;

    public ?string $statusBanner = null;

    public string $syncSignature = '';

    public function mount(LiveSyncService $syncService): void
    {
        $user = auth()->user();
        if ($user !== null) {
            $this->syncSignature = $syncService->forTutor($user, $this->inspectedStudentId);
        }
    }

    public function syncLive(LiveSyncService $syncService): void
    {
        $user = auth()->user();
        if ($user === null) {
            $this->skipRender();

            return;
        }

        $latest = $syncService->forTutor($user, $this->inspectedStudentId);
        if ($latest === $this->syncSignature) {
            $this->skipRender();

            return;
        }

        $this->syncSignature = $latest;
    }

    public function selectClassroom(int $classroomId): void
    {
        $classroom = Classroom::query()->findOrFail($classroomId);
        Gate::authorize('view', $classroom);

        $this->selectedClassroomId = $classroom->id;
        $this->search = '';
        $this->onlyNeedsAttention = false;
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->onlyNeedsAttention = false;
    }

    public function inspectStudentProfile(int $studentId): void
    {
        /** @var User|null $viewer */
        $viewer = auth()->user();
        abort_if($viewer === null, 403);

        if (! $viewer->hasRole(UserRole::Admin->value)) {
            $canInspect = Classroom::query()
                ->whereHas('tutors', static fn ($q) => $q->where('users.id', $viewer->id))
                ->whereHas('students', static fn ($q) => $q->where('users.id', $studentId))
                ->exists();
            abort_unless($canInspect, 403);
        }

        $this->inspectedStudentId = $studentId;
        $this->syncSignature = app(LiveSyncService::class)->forTutor($viewer, $studentId);
    }

    public function closeStudentProfile(): void
    {
        $this->inspectedStudentId = null;
    }

    public function toggleProfileSync(LmsSettingsService $settings): void
    {
        /** @var User|null $viewer */
        $viewer = auth()->user();
        abort_unless($viewer !== null && $viewer->hasAnyRole([UserRole::Tutor->value, UserRole::Admin->value]), 403);

        $nextState = ! (bool) config('lms.adaptive.sync_start_level_from_profile', false);
        $settings->saveMany([
            'adaptive.sync_start_level_from_profile' => $nextState,
        ]);

        $this->statusBanner = $nextState
            ? 'Sinkronisasi A2 diaktifkan: sesi latihan lanjutan siswa otomatis menyesuaikan level awal dari rating profilnya.'
            : 'Sinkronisasi A2 dinonaktifkan: semua sesi latihan kembali dimulai dari level awal standar.';
    }

    public function render(StudentProfileService $profileService): View
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_if($user === null, 403);

        $classroomsQuery = Classroom::query()
            ->withCount('students')
            ->orderByDesc('level')
            ->orderBy('name');

        if (! $user->hasRole(UserRole::Admin->value)) {
            $classroomsQuery->whereHas('tutors', static function ($query) use ($user): void {
                $query->where('users.id', $user->id);
            });
        }

        $classrooms = $classroomsQuery->get();

        $activeClassroom = $this->selectedClassroomId
            ? $classrooms->firstWhere('id', $this->selectedClassroomId)
            : $classrooms->first();

        if ($activeClassroom !== null && $this->selectedClassroomId === null) {
            $this->selectedClassroomId = $activeClassroom->id;
        }

        $subjects = Subject::query()
            ->with(['topics' => static fn ($query) => $query->withCount('skills')->orderBy('sort_order')])
            ->orderBy('id')
            ->get();

        $skills = Skill::query()
            ->with('topic')
            ->when($this->selectedTopicCode === 'with_questions', static function ($query): void {
                $query->where(static function ($sub): void {
                    $sub->has('questions')->orHas('studentMasteries');
                });
            })
            ->when(
                ! in_array($this->selectedTopicCode, ['all', 'with_questions'], true),
                function ($query): void {
                    $query->whereHas('topic', function ($sub): void {
                        $sub->where('topics.code', $this->selectedTopicCode);
                    });
                }
            )
            ->orderBy('topic_id')
            ->orderBy('sort_order')
            ->get();

        $students = collect();
        $skillAverages = collect();

        if ($activeClassroom !== null) {
            $allClassStudents = $activeClassroom->students()
                ->with([
                    'skillMasteries',
                    'practiceSessions' => static fn ($query) => $query->latest('started_at')->latest('id'),
                ])
                ->orderBy('name')
                ->get();

            $skillAverages = $skills->map(static function (Skill $skill) use ($allClassStudents): array {
                $scores = $allClassStudents
                    ->map(static fn ($student) => $student->skillMasteries->firstWhere('skill_id', $skill->id)?->score)
                    ->filter(static fn ($score): bool => $score !== null);

                $attentionCount = $allClassStudents
                    ->filter(static function ($student) use ($skill): bool {
                        $m = $student->skillMasteries->firstWhere('skill_id', $skill->id);

                        return $m !== null && $m->status === MasteryStatus::NeedsAttention;
                    })
                    ->count();

                return [
                    'skill' => $skill,
                    'avg_score' => $scores->isNotEmpty() ? round((float) $scores->avg(), 1) : null,
                    'assessed_count' => $scores->count(),
                    'attention_count' => $attentionCount,
                ];
            });

            $students = $allClassStudents->filter(function ($student): bool {
                if ($this->search !== '') {
                    $needle = mb_strtolower(trim($this->search));
                    $matchesName = str_contains(mb_strtolower($student->name), $needle);
                    $matchesCode = $student->student_code !== null && str_contains(mb_strtolower($student->student_code), $needle);
                    if (! $matchesName && ! $matchesCode) {
                        return false;
                    }
                }

                if ($this->onlyNeedsAttention) {
                    return $student->skillMasteries->contains('status', MasteryStatus::NeedsAttention);
                }

                return true;
            })->values();
        }

        $inspectedStudent = $this->inspectedStudentId
            ? User::query()->find($this->inspectedStudentId)
            : null;

        return view('livewire.tutor.class-dashboard', [
            'classrooms' => $classrooms,
            'activeClassroom' => $activeClassroom,
            'subjects' => $subjects,
            'skills' => $skills,
            'students' => $students,
            'skillAverages' => $skillAverages,
            'masteredThreshold' => (int) config('lms.mastery.mastered_min_score', 75),
            'syncEnabled' => (bool) config('lms.adaptive.sync_start_level_from_profile', false),
            'inspectedProfile' => $inspectedStudent ? $profileService->buildFor($inspectedStudent) : null,
        ]);
    }
}
