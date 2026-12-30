<?php

namespace Tests\Feature;

use App\Enums\RemedialStatus;
use App\Enums\UserRole;
use App\Livewire\Parent\ChildProgressDashboard;
use App\Livewire\Student\QuizCatalog;
use App\Livewire\Tutor\RemedialQueue;
use App\Models\PracticeSession;
use App\Models\RemedialRecommendation;
use App\Models\User;
use Database\Seeders\LmsCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LmsCoreSeeder::class);
    }

    public function test_login_screen_renders_and_public_registration_is_disabled(): void
    {
        $response = $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('My KE')
            ->assertSee('Email')
            ->assertSee('Password')
            ->assertSee('images/brand/konstanta-logo-icon.png')
            ->assertDontSee('Daftar Akun')
            ->assertDontSee('Login Cepat (Mode Lokal)');

        $this->assertFileExists(public_path('images/brand/konstanta-logo-icon.png'));

        foreach (['ui', 'ugm', 'itb', 'ipb', 'unj', 'unair', 'its', 'undip', 'uns', 'ub', 'unpad', 'upi'] as $ptnSlug) {
            $relativePath = "images/ptn/{$ptnSlug}.png";
            $response->assertSee($relativePath);
            $this->assertFileExists(public_path($relativePath));
        }

        $this->get('/register')->assertNotFound();
    }

    public function test_guests_are_redirected_to_login_on_all_protected_portals(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/siswa')->assertRedirect('/login');
        $this->get('/tutor')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/orang-tua')->assertRedirect('/login');
    }

    public function test_fortify_login_redirects_all_four_roles_to_their_portals_and_handles_invalid_credentials(): void
    {
        $this->from('/login')
            ->post('/login', [
                'email' => 'siswa1@konstanta.test',
                'password' => 'salah-password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $cases = [
            'admin@konstanta.test' => '/admin',
            'tutor@konstanta.test' => '/tutor',
            'siswa1@konstanta.test' => '/siswa',
            'siswa2@konstanta.test' => '/siswa',
            'siswa3@konstanta.test' => '/siswa',
            'siswa4@konstanta.test' => '/siswa',
            'siswa5@konstanta.test' => '/siswa',
            'ortu1@konstanta.test' => '/orang-tua',
            'ortu@konstanta.test' => '/orang-tua',
            'ortu3@konstanta.test' => '/orang-tua',
            'ortu4@konstanta.test' => '/orang-tua',
            'ortu5@konstanta.test' => '/orang-tua',
        ];

        foreach ($cases as $email => $expectedPath) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'password',
            ])->assertRedirect($expectedPath);

            $this->assertAuthenticated();
            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_spatie_role_middleware_blocks_cross_role_access(): void
    {
        $student = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $parent = User::query()->where('email', 'ortu@konstanta.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@konstanta.test')->firstOrFail();

        $this->actingAs($student)->get('/admin')->assertForbidden();
        $this->actingAs($student)->get('/tutor')->assertForbidden();
        $this->actingAs($student)->get('/orang-tua')->assertForbidden();
        $this->actingAs($student)->get('/siswa')->assertOk();

        $this->actingAs($tutor)->get('/admin')->assertForbidden();
        $this->actingAs($tutor)->get('/orang-tua')->assertForbidden();
        $this->actingAs($tutor)->get('/siswa')->assertForbidden();
        $this->actingAs($tutor)->get('/tutor')->assertOk();

        $this->actingAs($parent)->get('/admin')->assertForbidden();
        $this->actingAs($parent)->get('/tutor')->assertForbidden();
        $this->actingAs($parent)->get('/siswa')->assertForbidden();
        $this->actingAs($parent)->get('/orang-tua')->assertOk();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/kelas')->assertOk();
        $this->actingAs($admin)->get('/admin/skill-map')->assertOk();
    }

    public function test_policies_isolate_student_sessions_parent_children_and_tutor_remedials(): void
    {
        $siswa1 = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();
        $siswa2 = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
        $parent = User::query()->where('email', 'ortu@konstanta.test')->firstOrFail();

        $siswa2Session = PracticeSession::query()->where('student_id', $siswa2->id)->firstOrFail();

        // Siswa 1 cannot view Siswa 2's report session.
        $this->actingAs($siswa1)
            ->get(route('student.reports', ['session' => $siswa2Session->id]))
            ->assertForbidden();

        // Parent of Siswa 2 cannot select Siswa 1.
        Livewire::actingAs($parent)
            ->test(ChildProgressDashboard::class)
            ->call('selectChild', $siswa1->id)
            ->assertForbidden();

        // Unassigned tutor cannot decide remedial for a student outside their classrooms.
        $otherTutor = User::factory()->role(UserRole::Tutor)->create();
        $pending = RemedialRecommendation::query()
            ->where('status', RemedialStatus::Pending->value)
            ->firstOrFail();

        Livewire::actingAs($otherTutor)
            ->test(RemedialQueue::class)
            ->call('startDecision', $pending->id, 'approved')
            ->assertForbidden();
    }

    public function test_dev_quick_login_is_blocked_outside_local_environment(): void
    {
        $admin = User::query()->where('email', 'admin@konstanta.test')->firstOrFail();

        $this->post(route('dev.quick-login', $admin))->assertForbidden();
    }

    public function test_login_and_authenticated_pages_disable_bfcache_and_redirect_authenticated_users_from_login(): void
    {
        $loginResponse = $this->get('/login')->assertOk();
        $this->assertStringContainsString('no-store', (string) $loginResponse->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $loginResponse->headers->get('Pragma'));
        $loginResponse->assertSee('@pageshow.window', false);

        $student = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();

        $dashboardResponse = $this->actingAs($student)->get('/siswa')->assertOk();
        $this->assertStringContainsString('no-store', (string) $dashboardResponse->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $dashboardResponse->headers->get('Pragma'));

        $this->actingAs($student)
            ->get('/login')
            ->assertRedirect('/siswa');
    }

    public function test_student_catalog_and_tutor_remedial_actions_work_for_authorized_roles(): void
    {
        $student = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();

        Livewire::actingAs($student)
            ->test(QuizCatalog::class)
            ->assertSee('ELC-PM-STD-001')
            ->set('search', 'ELC-PK-ALJ-006')
            ->assertSee('ELC-PK-ALJ-006')
            ->assertDontSee('ELC-PM-STD-001')
            ->call('resetFilters')
            ->assertSee('ELC-PM-STD-001')
            ->call('openPreview', 1)
            ->call('toggleExplanation')
            ->assertSet('showExplanation', true)
            ->assertSee('Konsep Kunci')
            ->assertSee('Trik Cepat Konstanta');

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
            ->set('tutorNote', 'Ulangi latihan pemodelan SPLTV level Sedang.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $pending->refresh();
        $this->assertSame(RemedialStatus::Approved, $pending->status);
        $this->assertSame($tutor->id, $pending->tutor_id);
    }
}
