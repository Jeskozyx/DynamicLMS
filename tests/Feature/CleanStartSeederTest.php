<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Classroom;
use App\Models\LearningMaterial;
use App\Models\MaterialProgress;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\QuestionAttempt;
use App\Models\RemedialRecommendation;
use App\Models\Skill;
use App\Models\StudentSkillMastery;
use App\Models\User;
use Database\Seeders\CleanStartSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CleanStartSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_clean_start_seeder_populates_only_accounts_curriculum_and_question_bank(): void
    {
        $this->seed(CleanStartSeeder::class);

        $this->assertSame(12, User::query()->count());
        $this->assertSame(3, Classroom::query()->count());
        $this->assertSame(51, Skill::query()->count());
        $this->assertSame(10, LearningMaterial::query()->count());
        $this->assertSame(3060, Question::query()->count());

        // Zero transactional/activity records so the user can experience every workflow from scratch.
        $this->assertSame(0, PracticeSession::query()->count());
        $this->assertSame(0, QuestionAttempt::query()->count());
        $this->assertSame(0, StudentSkillMastery::query()->count());
        $this->assertSame(0, RemedialRecommendation::query()->count());
        $this->assertSame(0, Assignment::query()->count());
        $this->assertSame(0, AssignmentSubmission::query()->count());
        $this->assertSame(0, MaterialProgress::query()->count());
    }

    public function test_all_four_role_portals_render_clean_empty_states_with_clean_start_seeder(): void
    {
        $this->seed(CleanStartSeeder::class);

        $admin = User::query()->where('email', 'admin@konstanta.test')->firstOrFail();
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $student = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
        $parent = User::query()->where('email', 'ortu@konstanta.test')->firstOrFail();
        $skill = Skill::query()->where('code', 'PM-STD')->firstOrFail();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/kelas')->assertOk();
        $this->actingAs($admin)->get('/admin/skill-map')->assertOk();

        $this->actingAs($tutor)->get('/tutor')->assertOk();
        $this->actingAs($tutor)->get('/tutor/kelas')->assertOk();
        $this->actingAs($tutor)->get('/tutor/bank-soal')->assertOk();

        $this->actingAs($student)->get('/siswa')->assertOk()->assertSee('Overall Rating')->assertSee('Belum Diuji');
        $this->actingAs($student)->get('/siswa/katalog-soal')->assertOk()->assertSee('ELC-PM-STD-001');
        $this->actingAs($student)->get('/siswa/rapor')->assertOk();
        $this->actingAs($student)->get(route('student.practice', $skill))->assertOk();

        $this->actingAs($parent)->get('/orang-tua')->assertOk()->assertSee('Bima Mahendra');
    }
}
