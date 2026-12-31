<?php

namespace Tests\Feature;

use App\Enums\RemedialStatus;
use App\Livewire\Admin\ClassroomDirectory;
use App\Livewire\Parent\ChildProgressDashboard;
use App\Livewire\Student\SkillMapOverview;
use App\Livewire\Tutor\ClassDashboard;
use App\Livewire\Tutor\RemedialQueue;
use App\Models\RemedialRecommendation;
use App\Models\Skill;
use App\Models\User;
use App\Services\Adaptive\AdaptiveEngineService;
use App\Services\Realtime\LiveSyncService;
use App\Services\Settings\LmsSettingsService;
use App\Services\Users\StudentAvatarService;
use Database\Seeders\CleanStartSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RealtimeLiveSyncTest extends TestCase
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

    public function test_student_photo_upload_triggers_live_sync_on_parent_admin_and_tutor_views(): void
    {
        Storage::fake('public');

        $student = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();
        $parent = $student->parents()->firstOrFail();
        $admin = User::query()->where('email', 'admin@konstanta.test')->firstOrFail();
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();

        $parentComponent = Livewire::actingAs($parent)->test(ChildProgressDashboard::class);
        $adminComponent = Livewire::actingAs($admin)
            ->test(ClassroomDirectory::class)
            ->call('inspectStudentProfile', $student->id);
        $tutorComponent = Livewire::actingAs($tutor)
            ->test(ClassDashboard::class)
            ->call('inspectStudentProfile', $student->id);

        $initialParentSig = $parentComponent->get('syncSignature');
        $initialAdminSig = $adminComponent->get('syncSignature');
        $initialTutorSig = $tutorComponent->get('syncSignature');

        // Idle poll when nothing changed keeps the exact same signature.
        $parentComponent->call('syncLive')->assertSet('syncSignature', $initialParentSig);

        // Student uploads a new portrait photo.
        $avatar = app(StudentAvatarService::class)->storeUpload(
            $student,
            UploadedFile::fake()->image('nadia-baru.png', 300, 360),
            'cutout',
            105,
            25
        );
        $this->assertTrue($avatar['has_photo']);
        $avatarBaseUrl = route('media.avatar', ['user' => $student->id]);

        // Next syncLive tick refreshes Parent 3D card, Admin open modal, and Tutor open modal without page reload.
        $parentComponent
            ->call('syncLive')
            ->assertNotSet('syncSignature', $initialParentSig)
            ->assertSee($avatarBaseUrl, false);

        $adminComponent
            ->call('syncLive')
            ->assertNotSet('syncSignature', $initialAdminSig)
            ->assertSet('inspectedStudentId', $student->id)
            ->assertSee($avatarBaseUrl, false);

        $tutorComponent
            ->call('syncLive')
            ->assertNotSet('syncSignature', $initialTutorSig)
            ->assertSet('inspectedStudentId', $student->id)
            ->assertSee($avatarBaseUrl, false);
    }

    public function test_practice_attempt_and_remedial_decision_change_live_sync_fingerprints(): void
    {
        $sync = app(LiveSyncService::class);
        $student = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();
        $parent = $student->parents()->firstOrFail();
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $skill = Skill::query()->where('code', 'PK-BIL')->firstOrFail();

        $beforeParent = $sync->forParent($parent, $student->id);
        $beforeTutor = $sync->forTutor($tutor, $student->id);

        // Student records an adaptive attempt.
        $engine = app(AdaptiveEngineService::class);
        $session = $engine->startOrResumeSession($student, $skill, true);
        $question = $engine->nextQuestion($session);
        $this->assertNotNull($question);
        $engine->recordAttempt($session, $question, 'A', 15);

        $this->assertNotSame($beforeParent, $sync->forParent($parent, $student->id));
        $this->assertNotSame($beforeTutor, $sync->forTutor($tutor, $student->id));

        // Tutor remedial decision updates Student's signature immediately.
        $beforeStudent = $sync->forStudent($student);
        RemedialRecommendation::query()->create([
            'student_id' => $student->id,
            'skill_id' => $skill->id,
            'trigger_session_id' => $session->id,
            'reason_text' => 'Butuh penguatan konsep bilangan.',
            'status' => RemedialStatus::Approved,
            'tutor_id' => $tutor->id,
            'decided_at' => now(),
        ]);

        $this->assertNotSame($beforeStudent, $sync->forStudent($student));
    }

    public function test_live_sync_pauses_while_photo_modal_or_remedial_note_form_is_open(): void
    {
        $student = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $skill = Skill::query()->where('code', 'PK-BIL')->firstOrFail();

        // Student opens photo modal -> syncLive pauses even when settings change in background.
        $studentComponent = Livewire::actingAs($student)
            ->test(SkillMapOverview::class)
            ->call('openPhotoModal');
        $studentSig = $studentComponent->get('syncSignature');

        app(LmsSettingsService::class)->saveMany(['adaptive.sync_start_level_from_profile' => true]);

        $studentComponent
            ->call('syncLive')
            ->assertSet('showPhotoModal', true)
            ->assertSet('syncSignature', $studentSig);

        // Tutor starts writing a remedial decision -> syncLive pauses and preserves typed tutorNote.
        $rec = RemedialRecommendation::query()->create([
            'student_id' => $student->id,
            'skill_id' => $skill->id,
            'reason_text' => 'Kesalahan berulang pada level mudah.',
            'status' => RemedialStatus::Pending,
        ]);

        $tutorComponent = Livewire::actingAs($tutor)
            ->test(RemedialQueue::class)
            ->call('startDecision', $rec->id, 'adjusted')
            ->set('tutorNote', 'Ulangi latihan dasar terlebih dahulu');
        $tutorSig = $tutorComponent->get('syncSignature');

        app(LmsSettingsService::class)->saveMany(['adaptive.sync_start_level_from_profile' => false]);

        $tutorComponent
            ->call('syncLive')
            ->assertSet('activeDecisionId', $rec->id)
            ->assertSet('tutorNote', 'Ulangi latihan dasar terlebih dahulu')
            ->assertSet('syncSignature', $tutorSig);
    }
}
