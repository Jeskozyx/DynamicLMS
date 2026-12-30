<?php

namespace Tests\Feature;

use App\Enums\RemedialStatus;
use App\Enums\UserRole;
use App\Livewire\Student\QuizCatalog;
use App\Livewire\Tutor\RemedialQueue;
use App\Models\RemedialRecommendation;
use App\Models\User;
use Database\Seeders\LmsCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoleDashboardsAndSwitcherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('lms.dev_role_switcher.enabled', true);
        $this->seed(LmsCoreSeeder::class);
    }

    public function test_root_redirects_to_active_role_home_and_all_role_pages_render(): void
    {
        $this->get('/')->assertRedirect(route('student.dashboard'));

        $student = User::query()->where('role', UserRole::Student->value)->firstOrFail();
        $tutor = User::query()->where('role', UserRole::Tutor->value)->firstOrFail();
        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $parent = User::query()->where('role', UserRole::Parent->value)->firstOrFail();

        $this->actingAs($student)->get(route('student.dashboard'))->assertOk()->assertSee('Beranda dan Peta Keterampilan');
        $this->actingAs($student)->get(route('student.catalog'))->assertOk()->assertSee('Katalog Bank Soal Matematika TKA');

        $this->actingAs($tutor)->get(route('tutor.dashboard'))->assertOk()->assertSee('Antrean Keputusan Remedial');
        $this->actingAs($tutor)->get(route('tutor.questions'))->assertOk()->assertSee('Bank Soal dan Cakupan Q-Matrix');

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Ringkasan Operasional ELC');
        $this->actingAs($admin)->get(route('admin.classrooms'))->assertOk()->assertSee('Kelas ELC dan Relasi Akun');
        $this->actingAs($admin)->get(route('admin.skill-map'))->assertOk()->assertSee('Struktur Kurikulum dan Skill Map');

        $this->actingAs($parent)->get(route('parent.dashboard'))->assertOk()->assertSee('Ringkasan Perkembangan Belajar Anak');
    }

    public function test_dev_role_switcher_switches_active_user_and_redirects_to_role_home(): void
    {
        $tutor = User::query()->where('role', UserRole::Tutor->value)->firstOrFail();
        $parent = User::query()->where('role', UserRole::Parent->value)->firstOrFail();

        $this->post(route('dev.switch-user'), ['user_id' => $tutor->id])
            ->assertRedirect(route('tutor.dashboard'));

        $this->assertSame($tutor->id, session(config('lms.dev_role_switcher.session_key')));

        $this->post(route('dev.switch-user'), ['user_id' => $parent->id])
            ->assertRedirect(route('parent.dashboard'));

        $this->assertSame($parent->id, session(config('lms.dev_role_switcher.session_key')));
    }

    public function test_dev_role_switcher_returns_forbidden_when_disabled(): void
    {
        config()->set('lms.dev_role_switcher.enabled', false);
        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();

        $this->post(route('dev.switch-user'), ['user_id' => $admin->id])->assertForbidden();
    }

    public function test_student_quiz_catalog_filters_and_resets_questions(): void
    {
        $student = User::query()->where('role', UserRole::Student->value)->firstOrFail();

        Livewire::actingAs($student)
            ->test(QuizCatalog::class)
            ->assertSee('TKA-MAT-001')
            ->set('search', 'TKA-MAT-042')
            ->assertSee('TKA-MAT-042')
            ->assertDontSee('TKA-MAT-001')
            ->set('search', 'kata-kunci-tidak-ada-999')
            ->assertSee('Tidak ada soal yang cocok dengan filter')
            ->call('resetFilters')
            ->assertSee('TKA-MAT-001')
            ->call('openPreview', 1)
            ->assertSet('previewQuestionId', 1)
            ->assertSet('showExplanation', false)
            ->call('toggleExplanation')
            ->assertSet('previewQuestionId', 1)
            ->assertSet('showExplanation', true)
            ->assertSee('Konsep Kunci')
            ->assertSee('Trik Cepat Konstanta');
    }

    public function test_tutor_can_approve_and_validate_remedial_decision(): void
    {
        $tutor = User::query()->where('role', UserRole::Tutor->value)->firstOrFail();
        $pending = RemedialRecommendation::query()
            ->where('status', RemedialStatus::Pending->value)
            ->firstOrFail();

        Livewire::actingAs($tutor)
            ->test(RemedialQueue::class)
            ->call('startDecision', $pending->id, 'rejected')
            ->set('tutorNote', '')
            ->call('submitDecision')
            ->assertHasErrors(['tutorNote'])
            ->call('startDecision', $pending->id, 'approved')
            ->set('tutorNote', 'Ulangi latihan mean dan median 5 soal level Sedang.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $pending->refresh();
        $this->assertSame(RemedialStatus::Approved, $pending->status);
        $this->assertSame($tutor->id, $pending->tutor_id);
        $this->assertSame('Ulangi latihan mean dan median 5 soal level Sedang.', $pending->tutor_note);
    }
}
