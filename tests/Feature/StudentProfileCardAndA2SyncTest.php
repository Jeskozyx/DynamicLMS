<?php

namespace Tests\Feature;

use App\Enums\DifficultyLevel;
use App\Enums\MasteryStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\ClassroomDirectory;
use App\Livewire\Admin\SystemOverview;
use App\Livewire\Tutor\ClassDashboard;
use App\Models\Skill;
use App\Models\StudentSkillMastery;
use App\Models\User;
use App\Services\Adaptive\AdaptiveEngineService;
use App\Services\Mastery\StudentProfileService;
use App\Services\Settings\LmsSettingsService;
use Database\Seeders\CleanStartSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudentProfileCardAndA2SyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CleanStartSeeder::class);
    }

    protected function tearDown(): void
    {
        app(LmsSettingsService::class)->resetToDefaults();
        parent::tearDown();
    }

    public function test_student_profile_card_renders_empty_and_populated_states_with_patch_delta(): void
    {
        $student = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
        $skill = Skill::query()->where('code', 'PK-BIL')->firstOrFail();

        // Empty state (0 attempts)
        $emptyProfile = app(StudentProfileService::class)->buildFor($student);
        $this->assertNull($emptyProfile['ovr']);
        $this->assertFalse($emptyProfile['has_radar_data']);
        $this->assertCount(7, $emptyProfile['axes']);

        $this->actingAs($student)
            ->get('/siswa')
            ->assertOk()
            ->assertSee('Overall Rating')
            ->assertSee('Peta Kompetensi 7 Subtes UTBK-SNBT')
            ->assertSee('Belum ada riwayat latihan');

        // Record 2 attempts: first wrong (0%), second right (50%, delta +50)
        $engine = app(AdaptiveEngineService::class);
        $session = $engine->startOrResumeSession($student, $skill, true);

        $q1 = $engine->nextQuestion($session);
        $this->assertNotNull($q1);
        $wrongOpt = $q1->options->firstWhere('is_correct', false)?->label ?? 'A';
        $r1 = $engine->recordAttempt($session, $q1, $wrongOpt, 20);
        $this->assertSame(0.0, (float) $r1['mastery']->score);
        $this->assertNull($r1['previous_mastery_score']);

        $session->refresh();
        $q2 = $engine->nextQuestion($session);
        $this->assertNotNull($q2);
        $rightOpt = $q2->options->firstWhere('is_correct', true)?->label ?? 'B';
        $r2 = $engine->recordAttempt($session, $q2, $rightOpt, 20);
        $this->assertSame(50.0, (float) $r2['mastery']->score);
        $this->assertSame(0.0, $r2['previous_mastery_score']);
        $this->assertSame(50.0, $r2['mastery_delta']);

        $student->refresh();
        $profile = app(StudentProfileService::class)->buildFor($student);
        $this->assertSame(50, $profile['ovr']);
        $this->assertSame(50, $profile['ovr_delta']);
        $this->assertTrue($profile['has_radar_data']);

        $pkAxis = collect($profile['axes'])->firstWhere('code', 'PK');
        $this->assertNotNull($pkAxis);
        $this->assertSame(50, $pkAxis['score']);
        $this->assertSame(1, $pkAxis['assessed_count']);
        $this->assertSame(3, $pkAxis['untested_count']);
        $this->assertSame(1, $pkAxis['correct_attempts']);
        $this->assertSame(2, $pkAxis['total_attempts']);
        $this->assertCount(1, $pkAxis['skills_breakdown']);
        $this->assertSame('PK-BIL', $pkAxis['skills_breakdown'][0]['code']);
        $this->assertSame('Bilangan', $pkAxis['skills_breakdown'][0]['name']);
        $this->assertSame('Naik 50 poin', $pkAxis['change_label']);
        $this->assertStringContainsString('1 submateri yang sudah dikerjakan', $pkAxis['summary_text']);

        $this->actingAs($student)
            ->get('/siswa')
            ->assertOk()
            ->assertSee('Arahkan kursor atau klik subtes untuk melihat rincian asal nilai.')
            ->assertSee('Naik 50 poin')
            ->assertSee('Rincian nilai Pengetahuan Kuantitatif (PK): 50')
            ->assertDontSee('>Delta<', false);
    }

    public function test_a2_sync_adjusts_starting_level_from_student_profile_and_respects_first_session(): void
    {
        $admin = User::query()->where('email', 'admin@konstanta.test')->firstOrFail();
        $student = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
        $masteredSkill = Skill::query()->where('code', 'PK-BIL')->firstOrFail();
        $weakSkill = Skill::query()->where('code', 'PPU-SIN')->firstOrFail();
        $untestedSkill = Skill::query()->where('code', 'PM-STD')->firstOrFail();

        StudentSkillMastery::query()->create([
            'student_id' => $student->id,
            'skill_id' => $masteredSkill->id,
            'score' => 90.0,
            'status' => MasteryStatus::Mastered,
            'total_attempts' => 5,
        ]);

        StudentSkillMastery::query()->create([
            'student_id' => $student->id,
            'skill_id' => $weakSkill->id,
            'score' => 30.0,
            'status' => MasteryStatus::NeedsAttention,
            'total_attempts' => 4,
        ]);

        $engine = app(AdaptiveEngineService::class);

        // When A2 is OFF (default), even a Mastered skill starts at Medium.
        $staticSession = $engine->startOrResumeSession($student, $masteredSkill, true);
        $this->assertSame(DifficultyLevel::Medium, $staticSession->current_level);

        // Enable A2 from Admin SystemOverview modal.
        Livewire::actingAs($admin)
            ->test(SystemOverview::class)
            ->call('openRuleEditor')
            ->set('syncStartLevelFromProfile', true)
            ->call('saveAdaptiveRules')
            ->assertHasNoErrors()
            ->assertSee('Aktif (Otomatis)');

        $this->assertTrue((bool) config('lms.adaptive.sync_start_level_from_profile'));

        // Mastered -> starts directly at Hard; NeedsAttention -> starts at Easy; Untested -> stays Medium.
        $hardStart = $engine->startOrResumeSession($student, $masteredSkill, true);
        $easyStart = $engine->startOrResumeSession($student, $weakSkill, true);
        $firstStart = $engine->startOrResumeSession($student, $untestedSkill, true);

        $this->assertSame(DifficultyLevel::Hard, $hardStart->current_level);
        $this->assertSame(DifficultyLevel::Easy, $easyStart->current_level);
        $this->assertSame(DifficultyLevel::Medium, $firstStart->current_level);
    }

    public function test_tutor_and_admin_can_inspect_student_pro_card_and_toggle_a2_with_rbac(): void
    {
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@konstanta.test')->firstOrFail();
        $student = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
        $unassignedTutor = User::factory()->role(UserRole::Tutor)->create();

        // Tutor can toggle A2 and open assigned student's Konstanta Pro Card.
        Livewire::actingAs($tutor)
            ->test(ClassDashboard::class)
            ->call('toggleProfileSync')
            ->assertSee('Sinkronisasi A2 diaktifkan')
            ->call('inspectStudentProfile', $student->id)
            ->assertSet('inspectedStudentId', $student->id)
            ->assertSee('Overall Rating')
            ->assertSee($student->name)
            ->call('closeStudentProfile')
            ->assertSet('inspectedStudentId', null);

        $this->assertTrue((bool) config('lms.adaptive.sync_start_level_from_profile'));

        // Unassigned tutor cannot inspect a student outside their classrooms.
        Livewire::actingAs($unassignedTutor)
            ->test(ClassDashboard::class)
            ->call('inspectStudentProfile', $student->id)
            ->assertForbidden();

        // Student cannot toggle A2.
        Livewire::actingAs($student)
            ->test(ClassDashboard::class)
            ->call('toggleProfileSync')
            ->assertForbidden();

        // Admin can inspect any student's Konstanta Pro Card on /admin/kelas.
        Livewire::actingAs($admin)
            ->test(ClassroomDirectory::class)
            ->call('inspectStudentProfile', $student->id)
            ->assertSet('inspectedStudentId', $student->id)
            ->assertSee('Overall Rating')
            ->assertSee($student->name);
    }

    public function test_admin_can_switch_and_toggle_profile_card_modes_with_validation_and_rbac(): void
    {
        $admin = User::query()->where('email', 'admin@konstanta.test')->firstOrFail();
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $student = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();

        // Default: both Mode A (PES) and Mode D (Scout FM) active, switcher visible.
        $this->actingAs($student)
            ->get('/siswa')
            ->assertOk()
            ->assertSee('Gaya Scout FM')
            ->assertSee('Gaya PES Modern')
            ->assertSee('Tes Potensi Skolastik')
            ->assertSee('Fokus Naik Rating');

        // Admin cannot disable both modes at once.
        Livewire::actingAs($admin)
            ->test(SystemOverview::class)
            ->set('enablePesCard', false)
            ->set('enableFmCard', false)
            ->call('saveProfileCardSettings')
            ->assertHasErrors(['enablePesCard']);

        // Admin disables Mode A (PES) -> only Mode D (Scout FM) renders without switcher.
        Livewire::actingAs($admin)
            ->test(SystemOverview::class)
            ->set('enablePesCard', false)
            ->set('enableFmCard', true)
            ->call('saveProfileCardSettings')
            ->assertHasNoErrors()
            ->assertSet('defaultCardMode', 'fm_scout')
            ->assertSee('Tampilan Kartu Profil Diperbarui');

        $this->assertFalse((bool) config('lms.profile_card.enable_pes_card'));
        $this->assertTrue((bool) config('lms.profile_card.enable_fm_card'));

        $this->actingAs($student)
            ->get('/siswa')
            ->assertOk()
            ->assertSee('Tes Potensi Skolastik')
            ->assertSee('Jaring Atribut 7 Subtes')
            ->assertDontSee('Gaya PES Modern')
            ->assertDontSee('Fokus Naik Rating');

        // Resetting adaptive rules must NOT erase Admin's profile card choice.
        Livewire::actingAs($admin)
            ->test(SystemOverview::class)
            ->call('resetAdaptiveDefaults')
            ->assertHasNoErrors();

        $this->assertFalse((bool) config('lms.profile_card.enable_pes_card'));
        $this->assertTrue((bool) config('lms.profile_card.enable_fm_card'));

        // Admin switches to Mode A (PES) only -> Mode D disappears cleanly.
        Livewire::actingAs($admin)
            ->test(SystemOverview::class)
            ->set('enablePesCard', true)
            ->set('enableFmCard', false)
            ->call('saveProfileCardSettings')
            ->assertHasNoErrors()
            ->assertSet('defaultCardMode', 'pes_modern');

        $this->actingAs($student)
            ->get('/siswa')
            ->assertOk()
            ->assertSee('Fokus Naik Rating')
            ->assertDontSee('Gaya Scout FM')
            ->assertDontSee('Jaring Atribut 7 Subtes');

        // Non-admin cannot change profile card mode settings.
        Livewire::actingAs($tutor)
            ->test(SystemOverview::class)
            ->set('enablePesCard', true)
            ->set('enableFmCard', true)
            ->call('saveProfileCardSettings')
            ->assertForbidden();
    }
}
