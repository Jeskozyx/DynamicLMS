<?php

namespace Tests\Feature;

use App\Enums\DifficultyLevel;
use App\Livewire\Admin\SystemOverview;
use App\Models\Skill;
use App\Models\User;
use App\Services\Adaptive\AdaptiveEngineService;
use App\Services\Settings\LmsSettingsService;
use Database\Seeders\CleanStartSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAdaptiveRulesTest extends TestCase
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

    public function test_admin_can_customize_adaptive_rules_and_direct_demotion_takes_effect_immediately(): void
    {
        $admin = User::query()->where('email', 'admin@konstanta.test')->firstOrFail();
        $student = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
        $skill = Skill::query()->where('code', 'MAT-STAT-01')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(SystemOverview::class)
            ->call('openRuleEditor')
            ->assertSet('showRuleEditor', true)
            ->set('initialLevel', 'hard')
            ->set('promoteToMediumStreak', 1)
            ->set('promoteToHardStreak', 2)
            ->set('masterAtHardStreak', 2)
            ->set('demoteOnWrongCount', 1)
            ->set('demoteMode', 'direct_to_easy')
            ->set('stopForRemedialWrongCount', 3)
            ->set('masteredMinScore', 80)
            ->set('developingMinScore', 55)
            ->call('saveAdaptiveRules')
            ->assertHasNoErrors()
            ->assertSet('showRuleEditor', false)
            ->assertSee('Langsung ke Mudah')
            ->assertSee('3x total salah');

        $this->assertDatabaseHas('lms_settings', ['key' => 'adaptive.demote_mode', 'value' => 'direct_to_easy']);
        $this->assertDatabaseHas('lms_settings', ['key' => 'adaptive.stop_for_remedial_wrong_count', 'value' => '3']);

        // Verify AdaptiveEngineService immediately starts at Hard and drops straight to Easy on 1 wrong answer.
        $engine = app(AdaptiveEngineService::class);
        $session = $engine->startOrResumeSession($student, $skill, true);
        $this->assertSame(DifficultyLevel::Hard, $session->current_level);

        $question = $engine->nextQuestion($session);
        $this->assertNotNull($question);

        $result = $engine->recordAttempt($session, $question, null, 30, true);
        $this->assertSame(DifficultyLevel::Easy, $result['next_level']);
        $this->assertStringContainsString('langsung turun ke level Mudah', $result['transition_reason']);

        // Reset back to defaults cleanly.
        Livewire::actingAs($admin)
            ->test(SystemOverview::class)
            ->call('resetAdaptiveDefaults')
            ->assertSee('Bertahap')
            ->assertSee('6x total salah');

        $this->assertDatabaseCount('lms_settings', 0);
        $this->assertSame('medium', config('lms.adaptive.initial_level'));
        $this->assertSame('stepwise', config('lms.adaptive.demote_mode'));
    }

    public function test_validation_rejects_developing_threshold_greater_or_equal_to_mastered(): void
    {
        $admin = User::query()->where('email', 'admin@konstanta.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(SystemOverview::class)
            ->call('openRuleEditor')
            ->set('masteredMinScore', 70)
            ->set('developingMinScore', 70)
            ->call('saveAdaptiveRules')
            ->assertHasErrors(['developingMinScore']);
    }

    public function test_non_admin_cannot_modify_adaptive_rules(): void
    {
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();

        Livewire::actingAs($tutor)
            ->test(SystemOverview::class)
            ->call('openRuleEditor')
            ->assertForbidden();

        Livewire::actingAs($tutor)
            ->test(SystemOverview::class)
            ->call('saveAdaptiveRules')
            ->assertForbidden();
    }
}
