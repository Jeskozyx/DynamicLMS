<?php

namespace App\Livewire\Student;

use App\Enums\MasteryStatus;
use App\Enums\RemedialStatus;
use App\Models\RemedialRecommendation;
use App\Models\Subject;
use App\Services\Mastery\StudentProfileService;
use App\Services\Realtime\LiveSyncService;
use App\Services\Users\StudentAvatarService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Beranda & Skill Map')]
class SkillMapOverview extends Component
{
    use WithFileUploads;

    public string $statusFilter = 'all';

    public string $topicFilter = 'all';

    public bool $showPhotoModal = false;

    public mixed $photoUpload = null;

    public string $avatarFrameStyle = 'framed';

    public int $avatarZoom = 100;

    public int $avatarPosY = 20;

    public bool $autoRemoveBg = true;

    public ?string $photoFlashMessage = null;

    public ?string $photoWarningMessage = null;

    public string $syncSignature = '';

    public function mount(LiveSyncService $syncService): void
    {
        $student = auth()->user();
        if ($student !== null) {
            $this->syncSignature = $syncService->forStudent($student);
        }
    }

    public function syncLive(LiveSyncService $syncService): void
    {
        $student = auth()->user();
        if ($student === null || $this->showPhotoModal) {
            $this->skipRender();

            return;
        }

        $latest = $syncService->forStudent($student);
        if ($latest === $this->syncSignature) {
            $this->skipRender();

            return;
        }

        $this->syncSignature = $latest;
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = $status;
    }

    public function openPhotoModal(StudentAvatarService $avatarService): void
    {
        $student = auth()->user();
        abort_if($student === null, 403);

        $avatar = $avatarService->forUser($student);
        $this->avatarFrameStyle = $avatar['frame_style'];
        $this->avatarZoom = $avatar['zoom'];
        $this->avatarPosY = $avatar['pos_y'];
        $this->autoRemoveBg = (bool) config('lms.avatar.rembg_enabled', true);
        $this->photoUpload = null;
        $this->photoFlashMessage = null;
        $this->photoWarningMessage = null;
        $this->resetValidation();
        $this->showPhotoModal = true;
    }

    public function closePhotoModal(): void
    {
        $this->showPhotoModal = false;
        $this->photoUpload = null;
        $this->resetValidation();
    }

    public function updatedPhotoUpload(): void
    {
        $this->validateOnly('photoUpload', [
            'photoUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photoUpload.image' => 'File harus berupa gambar yang valid.',
            'photoUpload.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'photoUpload.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        if ($this->photoUpload !== null) {
            $ext = strtolower((string) $this->photoUpload->getClientOriginalExtension());
            $this->avatarFrameStyle = ($this->autoRemoveBg || $ext === 'png') ? 'cutout' : 'framed';
        }
    }

    public function savePhoto(StudentAvatarService $avatarService): void
    {
        $student = auth()->user();
        abort_if($student === null, 403);

        $this->validate([
            'photoUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'avatarFrameStyle' => ['required', 'in:framed,cutout'],
            'avatarZoom' => ['required', 'integer', 'min:100', 'max:160'],
            'avatarPosY' => ['required', 'integer', 'min:0', 'max:100'],
            'autoRemoveBg' => ['boolean'],
        ], [
            'photoUpload.image' => 'File harus berupa gambar yang valid.',
            'photoUpload.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'photoUpload.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $this->photoWarningMessage = null;

        if ($this->photoUpload !== null) {
            $saved = $avatarService->storeUpload(
                $student,
                $this->photoUpload,
                $this->avatarFrameStyle,
                $this->avatarZoom,
                $this->avatarPosY,
                $this->autoRemoveBg
            );

            if ($saved['bg_removed']) {
                $this->avatarFrameStyle = 'cutout';
                $this->photoFlashMessage = 'Foto profil tersimpan dengan background dihapus otomatis (gaya Timbul PES) dan langsung tampil pada kartu 3D Orang Tua.';
            } elseif (! empty($saved['bg_warning'])) {
                $this->photoFlashMessage = 'Foto profil asli tersimpan, tetapi hapus background otomatis dilewati.';
                $this->photoWarningMessage = $saved['bg_warning'];
            } else {
                $this->photoFlashMessage = 'Foto profil tersimpan dan langsung tampil pada kartu profil serta kartu 3D Orang Tua.';
            }
        } elseif ($avatarService->forUser($student)['has_photo']) {
            $avatarService->updateFraming(
                $student,
                $this->avatarFrameStyle,
                $this->avatarZoom,
                $this->avatarPosY
            );
            $this->photoFlashMessage = 'Pengaturan bingkai foto profil berhasil diperbarui.';
        } else {
            $this->addError('photoUpload', 'Pilih file foto JPG, PNG, atau WebP terlebih dahulu.');

            return;
        }

        $this->photoUpload = null;
        $this->showPhotoModal = false;
        $this->syncSignature = app(LiveSyncService::class)->forStudent($student->fresh() ?? $student);
    }

    public function removePhoto(StudentAvatarService $avatarService): void
    {
        $student = auth()->user();
        abort_if($student === null, 403);

        $avatarService->deletePhoto($student);

        $this->photoUpload = null;
        $this->avatarFrameStyle = 'framed';
        $this->avatarZoom = 100;
        $this->avatarPosY = 20;
        $this->showPhotoModal = false;
        $this->photoWarningMessage = null;
        $this->photoFlashMessage = 'Foto profil dihapus. Kartu kembali menampilkan siluet studio bawaan.';
        $this->syncSignature = app(LiveSyncService::class)->forStudent($student->fresh() ?? $student);
    }

    public function render(StudentProfileService $profileService): View
    {
        $student = auth()->user();

        $subjects = Subject::query()
            ->with([
                'topics' => static fn ($query) => $query
                    ->with([
                        'skills' => static fn ($sq) => $sq
                            ->with(['prerequisites', 'learningMaterials'])
                            ->withCount(['questions' => static fn ($qq) => $qq->where('is_active', true)])
                            ->orderBy('sort_order'),
                    ])
                    ->orderBy('sort_order'),
            ])
            ->orderBy('id')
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

        // Prefer skills that have active questions so the hero CTA always enters a ready adaptive session.
        $playableSkills = $allSkills->filter(static fn ($skill): bool => (int) $skill->questions_count > 0);
        $priorityPool = $playableSkills->isNotEmpty() ? $playableSkills : $allSkills;

        $prioritySkill = $priorityPool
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
            'playable_skills' => $playableSkills->count(),
        ];

        $classrooms = $student ? $student->classrooms()->get() : collect();

        return view('livewire.student.skill-map-overview', [
            'student' => $student,
            'studentProfile' => $student ? $profileService->buildFor($student) : null,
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
