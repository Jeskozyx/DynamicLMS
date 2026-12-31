<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\Question;
use App\Models\Skill;
use App\Models\Subject;
use App\Models\User;
use App\Services\Realtime\LiveSyncService;
use App\Services\Settings\LmsSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Ringkasan Operasional ELC')]
class SystemOverview extends Component
{
    public bool $showRuleEditor = false;

    public string $initialLevel = 'medium';

    public int $promoteToMediumStreak = 2;

    public int $promoteToHardStreak = 3;

    public int $masterAtHardStreak = 4;

    public int $demoteOnWrongCount = 1;

    public string $demoteMode = 'stepwise';

    public bool $syncStartLevelFromProfile = false;

    public int $stopForRemedialWrongCount = 6;

    public int $masteredMinScore = 75;

    public int $developingMinScore = 50;

    public bool $enablePesCard = false;

    public bool $enableFmCard = true;

    public string $defaultCardMode = 'fm_scout';

    public ?string $statusBanner = null;

    public string $statusTitle = 'Pengaturan Diperbarui';

    public string $syncSignature = '';

    public function mount(LiveSyncService $syncService): void
    {
        $this->hydrateFromConfig();
        $this->syncSignature = $syncService->forAdmin();
    }

    public function syncLive(LiveSyncService $syncService): void
    {
        if ($this->showRuleEditor) {
            $this->skipRender();

            return;
        }

        $latest = $syncService->forAdmin();
        if ($latest === $this->syncSignature) {
            $this->skipRender();

            return;
        }

        $this->syncSignature = $latest;
        $this->hydrateFromConfig();
    }

    public function openRuleEditor(): void
    {
        abort_unless(auth()->user()?->hasRole(UserRole::Admin->value), 403);

        $this->hydrateFromConfig();
        $this->resetValidation();
        $this->showRuleEditor = true;
    }

    public function closeRuleEditor(): void
    {
        $this->showRuleEditor = false;
        $this->resetValidation();
    }

    public function saveAdaptiveRules(LmsSettingsService $settings): void
    {
        abort_unless(auth()->user()?->hasRole(UserRole::Admin->value), 403);

        $validated = $this->validate([
            'initialLevel' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'promoteToMediumStreak' => ['required', 'integer', 'min:1', 'max:10'],
            'promoteToHardStreak' => ['required', 'integer', 'min:1', 'max:10'],
            'masterAtHardStreak' => ['required', 'integer', 'min:1', 'max:10'],
            'demoteOnWrongCount' => ['required', 'integer', 'min:1', 'max:5'],
            'demoteMode' => ['required', Rule::in(['stepwise', 'direct_to_easy'])],
            'syncStartLevelFromProfile' => ['required', 'boolean'],
            'stopForRemedialWrongCount' => ['required', 'integer', 'min:2', 'max:15'],
            'masteredMinScore' => ['required', 'integer', 'min:50', 'max:95'],
            'developingMinScore' => ['required', 'integer', 'min:20', 'max:85', 'lt:masteredMinScore'],
        ], [
            'developingMinScore.lt' => 'Ambang Sedang Berkembang harus lebih kecil dari ambang Sudah Dikuasai.',
            'stopForRemedialWrongCount.min' => 'Batas stop remedial minimal 2 kesalahan.',
        ]);

        $settings->saveMany([
            'adaptive.initial_level' => $validated['initialLevel'],
            'adaptive.promote_to_medium_streak' => (int) $validated['promoteToMediumStreak'],
            'adaptive.promote_to_hard_streak' => (int) $validated['promoteToHardStreak'],
            'adaptive.master_at_hard_streak' => (int) $validated['masterAtHardStreak'],
            'adaptive.demote_on_wrong_count' => (int) $validated['demoteOnWrongCount'],
            'adaptive.demote_mode' => $validated['demoteMode'],
            'adaptive.sync_start_level_from_profile' => (bool) $validated['syncStartLevelFromProfile'],
            'adaptive.stop_for_remedial_wrong_count' => (int) $validated['stopForRemedialWrongCount'],
            'mastery.mastered_min_score' => (int) $validated['masteredMinScore'],
            'mastery.developing_min_score' => (int) $validated['developingMinScore'],
        ]);

        $this->showRuleEditor = false;
        $this->statusTitle = 'Aturan Adaptif Diperbarui';
        $this->statusBanner = 'Aturan adaptif berhasil disimpan dan langsung berlaku untuk sesi Latihan Adaptif berikutnya.';
    }

    public function updatedEnablePesCard(bool $value): void
    {
        if (! $value && $this->enableFmCard) {
            $this->defaultCardMode = 'fm_scout';
        }
    }

    public function updatedEnableFmCard(bool $value): void
    {
        if (! $value && $this->enablePesCard) {
            $this->defaultCardMode = 'pes_modern';
        }
    }

    public function saveProfileCardSettings(LmsSettingsService $settings): void
    {
        abort_unless(auth()->user()?->hasRole(UserRole::Admin->value), 403);

        $validated = $this->validate([
            'enablePesCard' => ['required', 'boolean'],
            'enableFmCard' => ['required', 'boolean'],
            'defaultCardMode' => ['required', Rule::in(['pes_modern', 'fm_scout'])],
        ]);

        if (! $validated['enablePesCard'] && ! $validated['enableFmCard']) {
            $this->addError('enablePesCard', 'Minimal 1 mode kartu profil (Gaya PES Modern atau Gaya Scout FM) harus tetap aktif.');

            return;
        }

        $resolvedDefault = $validated['defaultCardMode'];
        if ($resolvedDefault === 'pes_modern' && ! $validated['enablePesCard']) {
            $resolvedDefault = 'fm_scout';
        } elseif ($resolvedDefault === 'fm_scout' && ! $validated['enableFmCard']) {
            $resolvedDefault = 'pes_modern';
        }

        $this->defaultCardMode = $resolvedDefault;

        $settings->saveMany([
            'profile_card.enable_pes_card' => (bool) $validated['enablePesCard'],
            'profile_card.enable_fm_card' => (bool) $validated['enableFmCard'],
            'profile_card.default_mode' => $resolvedDefault,
        ]);

        $this->statusTitle = 'Tampilan Kartu Profil Diperbarui';
        $this->statusBanner = 'Pengaturan mode kartu profil disimpan dan langsung berlaku di portal Siswa, Tutor, Orang Tua, dan Admin.';
    }

    public function resetAdaptiveDefaults(LmsSettingsService $settings): void
    {
        abort_unless(auth()->user()?->hasRole(UserRole::Admin->value), 403);

        $settings->resetPrefixes(['adaptive.', 'mastery.']);
        $this->hydrateFromConfig();
        $this->resetValidation();
        $this->showRuleEditor = false;
        $this->statusTitle = 'Aturan Adaptif Direset';
        $this->statusBanner = 'Aturan adaptif dikembalikan ke nilai bawaan (config/lms.php).';
    }

    private function hydrateFromConfig(): void
    {
        $this->initialLevel = (string) config('lms.adaptive.initial_level', 'medium');
        $this->promoteToMediumStreak = (int) config('lms.adaptive.promote_to_medium_streak', 2);
        $this->promoteToHardStreak = (int) config('lms.adaptive.promote_to_hard_streak', 3);
        $this->masterAtHardStreak = (int) config('lms.adaptive.master_at_hard_streak', 4);
        $this->demoteOnWrongCount = (int) config('lms.adaptive.demote_on_wrong_count', 1);
        $this->demoteMode = (string) config('lms.adaptive.demote_mode', 'stepwise');
        $this->syncStartLevelFromProfile = (bool) config('lms.adaptive.sync_start_level_from_profile', false);
        $this->stopForRemedialWrongCount = (int) config('lms.adaptive.stop_for_remedial_wrong_count', 6);
        $this->masteredMinScore = (int) config('lms.mastery.mastered_min_score', 75);
        $this->developingMinScore = (int) config('lms.mastery.developing_min_score', 50);
        $this->enablePesCard = (bool) config('lms.profile_card.enable_pes_card', false);
        $this->enableFmCard = (bool) config('lms.profile_card.enable_fm_card', true);
        $this->defaultCardMode = (string) config('lms.profile_card.default_mode', 'fm_scout');
    }

    public function render(LmsSettingsService $settings): View
    {
        $roleCounts = [
            'admin' => User::role(UserRole::Admin->value)->count(),
            'tutor' => User::role(UserRole::Tutor->value)->count(),
            'student' => User::role(UserRole::Student->value)->count(),
            'parent' => User::role(UserRole::Parent->value)->count(),
        ];

        $questionSources = Question::query()
            ->select('source', DB::raw('COUNT(*) as total'), DB::raw('MAX(synced_at) as last_synced_at'))
            ->groupBy('source')
            ->get();

        $classrooms = Classroom::query()
            ->withCount(['students', 'tutors'])
            ->orderByDesc('level')
            ->get();

        return view('livewire.admin.system-overview', [
            'roleCounts' => $roleCounts,
            'parentStudentLinks' => DB::table('parent_student')->count(),
            'subjectCount' => Subject::query()->count(),
            'skillCount' => Skill::query()->count(),
            'questionCount' => Question::query()->count(),
            'questionSources' => $questionSources,
            'classrooms' => $classrooms,
            'adaptiveConfig' => config('lms.adaptive'),
            'masteryConfig' => config('lms.mastery'),
            'profileCardConfig' => config('lms.profile_card'),
            'hasCustomOverrides' => $settings->hasCustomOverrides('adaptive.') || $settings->hasCustomOverrides('mastery.'),
            'hasCustomCardOverrides' => $settings->hasCustomOverrides('profile_card.'),
        ]);
    }
}
