<?php

namespace Tests\Feature;

use App\Enums\RemedialStatus;
use App\Enums\UserRole;
use App\Livewire\Parent\ChildProgressDashboard;
use App\Livewire\Student\AdaptivePracticePlayer;
use App\Livewire\Student\ItemAnalysisReport;
use App\Livewire\Tutor\ClassDashboard;
use App\Livewire\Tutor\RemedialQueue;
use App\Models\LearningMaterial;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\RemedialRecommendation;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\LmsCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GelombangDuaFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('lms.dev_role_switcher.enabled', true);
        $this->seed(LmsCoreSeeder::class);
    }

    public function test_adaptive_practice_player_records_attempt_and_shows_transition_feedback(): void
    {
        $student = User::query()->where('student_code', 'ELC12-001')->firstOrFail();
        $skill = Skill::query()->where('code', 'MAT-STAT-01')->firstOrFail();

        $this->actingAs($student)
            ->get(route('student.practice', $skill))
            ->assertOk()
            ->assertSee('Latihan Adaptif: '.$skill->name)
            ->assertDontSee('Lewati');

        $component = Livewire::actingAs($student)
            ->test(AdaptivePracticePlayer::class, ['skill' => $skill]);

        $questionId = $component->get('currentQuestionId');
        $this->assertNotNull($questionId);

        $question = Question::query()->with('options')->findOrFail($questionId);
        $correctLabel = $question->options->firstWhere('is_correct', true)?->label ?? 'A';

        // Submitting without an answer must fail validation.
        $component->call('submitAnswer', 10)->assertHasErrors(['answer']);

        $component
            ->set('selectedOption', $correctLabel)
            ->call('submitAnswer', 24)
            ->assertHasNoErrors()
            ->assertSee('Jawaban Benar')
            ->assertSee('Konsep Kunci')
            ->call('nextQuestion');

        $this->assertNotSame($questionId, $component->get('currentQuestionId'));
    }

    public function test_item_analysis_report_filters_wrong_answers_and_toggles_explanation(): void
    {
        $student = User::query()->where('student_code', 'ELC12-001')->firstOrFail();
        $session = PracticeSession::query()
            ->where('student_id', $student->id)
            ->with('attempts')
            ->firstOrFail();

        $this->actingAs($student)
            ->get(route('student.reports', ['session' => $session->id]))
            ->assertOk()
            ->assertSee('Rapor dan Analisis Butir Soal');

        $firstAttempt = $session->attempts->firstOrFail();

        Livewire::actingAs($student)
            ->test(ItemAnalysisReport::class, ['session' => $session])
            ->call('setOutcomeFilter', 'wrong')
            ->assertSet('outcomeFilter', 'wrong')
            ->call('setOutcomeFilter', 'all')
            ->call('toggleAttemptDetail', $firstAttempt->id)
            ->assertSet('expandedAttemptId', $firstAttempt->id)
            ->assertSee('Konsep Kunci');
    }

    public function test_tutor_class_dashboard_and_remedial_material_adjustment_work(): void
    {
        $tutor = User::query()->where('role', UserRole::Tutor->value)->firstOrFail();

        $this->actingAs($tutor)
            ->get(route('tutor.classes'))
            ->assertOk()
            ->assertSee('Matriks Siswa dan Keterampilan');

        Livewire::actingAs($tutor)
            ->test(ClassDashboard::class)
            ->set('onlyNeedsAttention', true)
            ->assertSee('Nadia Kusuma')
            ->set('search', 'ELC12-001')
            ->assertSee('Nadia Kusuma')
            ->call('resetFilters');

        $pending = RemedialRecommendation::query()
            ->where('status', RemedialStatus::Pending->value)
            ->firstOrFail();
        $material = LearningMaterial::query()->latest('id')->firstOrFail();

        Livewire::actingAs($tutor)
            ->test(RemedialQueue::class)
            ->call('startDecision', $pending->id, 'adjusted')
            ->set('selectedMaterialId', $material->id)
            ->set('tutorNote', 'Gunakan ringkasan konsep ini sebelum mengulang latihan level Sedang.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $pending->refresh();
        $this->assertSame(RemedialStatus::Adjusted, $pending->status);
        $this->assertSame($material->id, $pending->recommended_material_id);
    }

    public function test_parent_dashboard_renders_svg_trend_chart_and_toggles_accessible_table(): void
    {
        $parent = User::query()->where('email', 'ratna.ortu@konstanta.local')->firstOrFail();

        $this->actingAs($parent)
            ->get(route('parent.dashboard'))
            ->assertOk()
            ->assertSee('Bagaimana perkembangan akurasi latihan anak pada sesi terakhir?')
            ->assertSee('<svg', false);

        Livewire::actingAs($parent)
            ->test(ChildProgressDashboard::class)
            ->assertSet('showTrendTable', false)
            ->call('toggleTrendView')
            ->assertSet('showTrendTable', true)
            ->assertSee('Lihat sebagai grafik')
            ->assertSee('Topik / Keterampilan');
    }
}
