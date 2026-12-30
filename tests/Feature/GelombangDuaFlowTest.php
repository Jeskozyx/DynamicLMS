<?php

namespace Tests\Feature;

use App\Enums\MasteryStatus;
use App\Enums\RemedialStatus;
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
use App\Models\StudentSkillMastery;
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
        $this->seed(LmsCoreSeeder::class);
    }

    public function test_adaptive_practice_player_records_attempt_and_shows_transition_feedback(): void
    {
        $student = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();
        $skill = Skill::query()->where('code', 'PM-STD')->firstOrFail();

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
        $student = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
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
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();

        $this->actingAs($tutor)
            ->get(route('tutor.classes'))
            ->assertOk()
            ->assertSee('Matriks Siswa dan Keterampilan');

        Livewire::actingAs($tutor)
            ->test(ClassDashboard::class)
            ->set('onlyNeedsAttention', true)
            ->assertSee('Bima Mahendra')
            ->set('search', 'ELC12-002')
            ->assertSee('Bima Mahendra')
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
        $parent = User::query()->where('email', 'ortu@konstanta.test')->firstOrFail();

        $this->actingAs($parent)
            ->get(route('parent.dashboard'))
            ->assertOk()
            ->assertSee('Bima Mahendra')
            ->assertSee('Overall Rating')
            ->assertSee('Peta Kompetensi 7 Subtes UTBK-SNBT')
            ->assertDontSee('Mulai Latihan Adaptif')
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

    public function test_all_five_students_have_parents_and_varied_seeded_competency_profiles(): void
    {
        $pairs = [
            'ortu1@konstanta.test' => 'Nadia Kusuma',
            'ortu@konstanta.test' => 'Bima Mahendra',
            'ortu3@konstanta.test' => 'Rani Puspita',
            'ortu4@konstanta.test' => 'Galih Saputra',
            'ortu5@konstanta.test' => 'Aulia Rahma',
        ];

        foreach ($pairs as $parentEmail => $childName) {
            $parent = User::query()->where('email', $parentEmail)->firstOrFail();

            $this->actingAs($parent)
                ->get(route('parent.dashboard'))
                ->assertOk()
                ->assertSee($childName)
                ->assertSee('Overall Rating')
                ->assertDontSee('Mulai Latihan Adaptif');
        }

        // Verify full mastery spectrum (Mastered, Developing, NeedsAttention) and Remedial statuses exist.
        $this->assertGreaterThan(0, StudentSkillMastery::query()->where('status', MasteryStatus::Mastered->value)->count());
        $this->assertGreaterThan(0, StudentSkillMastery::query()->where('status', MasteryStatus::Developing->value)->count());
        $this->assertGreaterThan(0, StudentSkillMastery::query()->where('status', MasteryStatus::NeedsAttention->value)->count());

        $this->assertGreaterThan(0, RemedialRecommendation::query()->where('status', RemedialStatus::Pending->value)->count());
        $this->assertGreaterThan(0, RemedialRecommendation::query()->where('status', RemedialStatus::Approved->value)->count());
        $this->assertGreaterThan(0, RemedialRecommendation::query()->where('status', RemedialStatus::Adjusted->value)->count());
    }
}
