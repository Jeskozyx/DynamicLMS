<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Student\SkillMapOverview;
use App\Models\User;
use App\Services\Settings\LmsSettingsService;
use App\Services\Users\BackgroundRemovalService;
use Database\Seeders\CleanStartSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Parent3dCardAndStudentPhotoTest extends TestCase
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

    public function test_parent_dashboard_renders_3d_pes_card_without_old_scout_or_pes_mode_switcher(): void
    {
        // Even when Admin enables both Scout FM and PES Modern globally, Parent dashboard uses the 3D PES Broadcast Stage exclusively.
        app(LmsSettingsService::class)->update([
            'profile_card.enable_pes_card' => true,
            'profile_card.enable_fm_card' => true,
            'profile_card.default_mode' => 'fm_scout',
        ]);

        $parent = User::query()->where('email', 'ortu@konstanta.test')->firstOrFail();

        $this->actingAs($parent)
            ->get('/orang-tua')
            ->assertOk()
            ->assertSee('Overall Rating')
            ->assertSee('Jaring Atribut 7 Subtes')
            ->assertSee('Tren Akurasi Latihan')
            ->assertSee('Subtes Tuntas')
            ->assertSee('Submateri Diuji')
            ->assertSee('Lihat sebagai Tabel')
            ->assertDontSee('Mode Tampilan Kartu Profil')
            ->assertDontSee('Gaya Scout FM')
            ->assertDontSee('Gaya PES Modern');
    }

    public function test_student_can_upload_frame_and_remove_photo_and_parent_sees_it_with_rbac(): void
    {
        Storage::fake('public');

        $student = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();
        $otherStudent = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
        $linkedParent = $student->parents()->firstOrFail();
        $unlinkedParent = User::factory()->role(UserRole::Parent)->create();
        $admin = User::query()->where('email', 'admin@konstanta.test')->firstOrFail();
        $assignedTutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $unassignedTutor = User::factory()->role(UserRole::Tutor)->create();

        // Validation rejects non-image upload.
        Livewire::actingAs($student)
            ->test(SkillMapOverview::class)
            ->call('openPhotoModal')
            ->set('photoUpload', UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'))
            ->call('savePhoto')
            ->assertHasErrors(['photoUpload']);

        // Valid PNG upload without autoRemoveBg saves directly and selects cutout style.
        $pngFile = UploadedFile::fake()->image('potret-nadia.png', 320, 400);

        Livewire::actingAs($student)
            ->test(SkillMapOverview::class)
            ->call('openPhotoModal')
            ->set('autoRemoveBg', false)
            ->set('photoUpload', $pngFile)
            ->assertSet('avatarFrameStyle', 'cutout')
            ->set('avatarZoom', 115)
            ->set('avatarPosY', 30)
            ->call('savePhoto')
            ->assertHasNoErrors()
            ->assertSet('showPhotoModal', false)
            ->assertSee('Foto profil tersimpan');

        $student->refresh();
        $this->assertNotNull($student->avatar_path);
        $this->assertTrue(Storage::disk('public')->exists($student->avatar_path));
        $this->assertSame('cutout', $student->avatar_meta_json['frame_style'] ?? null);
        $this->assertSame(115, $student->avatar_meta_json['zoom'] ?? null);
        $this->assertSame(30, $student->avatar_meta_json['pos_y'] ?? null);

        // Parent dashboard immediately renders the uploaded photo URL on the 3D card.
        $avatarUrl = route('media.avatar', ['user' => $student->id]);
        $this->actingAs($linkedParent)
            ->get('/orang-tua')
            ->assertOk()
            ->assertSee($avatarUrl, false)
            ->assertDontSee('Foto belum diunggah siswa');

        // Authorized viewers can fetch the avatar media endpoint.
        $this->actingAs($student)->get($avatarUrl)->assertOk();
        $this->actingAs($linkedParent)->get($avatarUrl)->assertOk();
        $this->actingAs($admin)->get($avatarUrl)->assertOk();
        $this->actingAs($assignedTutor)->get($avatarUrl)->assertOk();

        // Unauthorized viewers receive 403 Forbidden.
        $this->actingAs($otherStudent)->get($avatarUrl)->assertForbidden();
        $this->actingAs($unlinkedParent)->get($avatarUrl)->assertForbidden();
        $this->actingAs($unassignedTutor)->get($avatarUrl)->assertForbidden();

        // Student deletes photo -> falls back to initials cleanly on Parent 3D card.
        Livewire::actingAs($student)
            ->test(SkillMapOverview::class)
            ->call('openPhotoModal')
            ->call('removePhoto')
            ->assertHasNoErrors()
            ->assertSee('Foto profil dihapus');

        $student->refresh();
        $this->assertNull($student->avatar_path);
        $this->actingAs($linkedParent)
            ->get('/orang-tua')
            ->assertOk()
            ->assertSee('Foto belum diunggah siswa');
    }

    public function test_student_photo_upload_uses_rembg_cutout_and_falls_back_gracefully_when_unavailable(): void
    {
        Storage::fake('public');

        $student = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();

        // 1. Successful rembg run converts uploaded JPG into transparent PNG cutout automatically.
        $this->app->bind(BackgroundRemovalService::class, static fn () => new class extends BackgroundRemovalService
        {
            public function removeBackground(string $inputAbsPath, string $outputAbsPath): array
            {
                $png = UploadedFile::fake()->image('cutout.png', 200, 260);
                copy($png->getRealPath(), $outputAbsPath);

                return ['ok' => true, 'error' => null, 'reason_code' => null];
            }
        });

        Livewire::actingAs($student)
            ->test(SkillMapOverview::class)
            ->call('openPhotoModal')
            ->set('autoRemoveBg', true)
            ->set('photoUpload', UploadedFile::fake()->image('selfie-nadia.jpg', 400, 500))
            ->call('savePhoto')
            ->assertHasNoErrors()
            ->assertSet('avatarFrameStyle', 'cutout')
            ->assertSee('background dihapus otomatis');

        $student->refresh();
        $this->assertNotNull($student->avatar_path);
        $this->assertStringEndsWith('.png', $student->avatar_path);
        $this->assertSame('cutout', $student->avatar_meta_json['frame_style'] ?? null);

        // 2. When rembg is unavailable, original photo still saves cleanly with a clear warning notice.
        $this->app->bind(BackgroundRemovalService::class, static fn () => new class extends BackgroundRemovalService
        {
            public function removeBackground(string $inputAbsPath, string $outputAbsPath): array
            {
                return [
                    'ok' => false,
                    'error' => 'Library rembg belum terpasang di Python lokal. Jalankan setup-rembg.bat sekali untuk memasangnya.',
                    'reason_code' => 'MISSING_REMBG',
                ];
            }
        });

        Livewire::actingAs($student)
            ->test(SkillMapOverview::class)
            ->call('openPhotoModal')
            ->set('autoRemoveBg', true)
            ->set('avatarFrameStyle', 'framed')
            ->set('photoUpload', UploadedFile::fake()->image('cadangan.jpg', 300, 400))
            ->call('savePhoto')
            ->assertHasNoErrors()
            ->assertSee('hapus background otomatis dilewati')
            ->assertSee('setup-rembg.bat');

        $student->refresh();
        $this->assertNotNull($student->avatar_path);
        $this->assertStringEndsWith('.jpg', $student->avatar_path);
    }

    public function test_direct_multipart_student_photo_endpoints_work_for_mobile_and_enforce_rbac(): void
    {
        Storage::fake('public');

        $student = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();
        $parent = $student->parents()->firstOrFail();

        // Direct multipart POST /siswa/foto saves photo cleanly without Livewire signed upload URLs.
        $this->actingAs($student)
            ->post('/siswa/foto', [
                'photo' => UploadedFile::fake()->image('hp-nadia.jpg', 320, 400),
                'frame_style' => 'framed',
                'zoom' => 110,
                'pos_y' => 25,
                'auto_remove_bg' => '0',
            ])
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHas('photo_flash');

        $student->refresh();
        $this->assertNotNull($student->avatar_path);
        $this->assertSame('framed', $student->avatar_meta_json['frame_style'] ?? null);

        // Non-student (Parent) cannot POST or DELETE student photo endpoint.
        $this->actingAs($parent)
            ->post('/siswa/foto', ['frame_style' => 'framed', 'zoom' => 100, 'pos_y' => 20])
            ->assertForbidden();

        // Student can delete via DELETE /siswa/foto.
        $this->actingAs($student)
            ->delete('/siswa/foto')
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHas('photo_flash');

        $student->refresh();
        $this->assertNull($student->avatar_path);
    }
}
