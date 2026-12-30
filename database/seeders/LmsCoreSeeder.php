<?php

namespace Database\Seeders;

use App\Enums\AssignmentSubmissionStatus;
use App\Enums\DifficultyLevel;
use App\Enums\MaterialType;
use App\Enums\PracticeMode;
use App\Enums\PracticeSessionStatus;
use App\Enums\RemedialStatus;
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
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Services\Mastery\MasteryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class LmsCoreSeeder extends Seeder
{
    public function run(MasteryService $masteryService): void
    {
        $this->call(RoleAndUserSeeder::class);

        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $class12 = Classroom::query()->where('name', '12 ELC A')->firstOrFail();

        $siswa1 = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();
        $siswa2 = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
        $siswa3 = User::query()->where('email', 'siswa3@konstanta.test')->firstOrFail();
        $siswa5 = User::query()->where('email', 'siswa5@konstanta.test')->firstOrFail();

        $subject = Subject::query()->updateOrCreate(
            ['code' => 'MAT-TKA'],
            [
                'name' => 'Matematika TKA',
                'description' => 'Mata pelajaran percontohan kelas Exclusive Learning Class (ELC) untuk penguasaan konsep TKA dan UTBK-SNBT.',
            ]
        );

        $topicStat = Topic::query()->updateOrCreate(
            ['code' => 'TOP-STAT'],
            [
                'subject_id' => $subject->id,
                'name' => 'Statistika Data Kelompok',
                'description' => 'Ukuran pemusatan dan letak data berkelompok dalam tabel distribusi frekuensi.',
                'sort_order' => 1,
            ]
        );

        $topicBrsd = Topic::query()->updateOrCreate(
            ['code' => 'TOP-BRSD'],
            [
                'subject_id' => $subject->id,
                'name' => 'Bangun Ruang Sisi Datar',
                'description' => 'Luas permukaan, volume, serta jarak titik, garis, dan bidang pada bangun ruang.',
                'sort_order' => 2,
            ]
        );

        $topicSpltv = Topic::query()->updateOrCreate(
            ['code' => 'TOP-SPLTV'],
            [
                'subject_id' => $subject->id,
                'name' => 'Sistem Persamaan Linear Tiga Variabel (SPLTV)',
                'description' => 'Penyelesaian aljabar dan pemodelan masalah kontekstual tiga variabel.',
                'sort_order' => 3,
            ]
        );

        $skillStat01 = Skill::query()->updateOrCreate(
            ['code' => 'MAT-STAT-01'],
            [
                'topic_id' => $topicStat->id,
                'name' => 'Mean dan Median Data Kelompok',
                'description' => 'Menghitung titik tengah, tepi kelas, rata-rata, dan median distribusi frekuensi.',
                'sort_order' => 1,
            ]
        );

        $skillStat02 = Skill::query()->updateOrCreate(
            ['code' => 'MAT-STAT-02'],
            [
                'topic_id' => $topicStat->id,
                'name' => 'Modus dan Kuartil Data Kelompok',
                'description' => 'Menentukan kelas modus, nilai modus, serta kuartil bawah dan atas.',
                'sort_order' => 2,
            ]
        );

        $skillBrsd01 = Skill::query()->updateOrCreate(
            ['code' => 'MAT-BRSD-01'],
            [
                'topic_id' => $topicBrsd->id,
                'name' => 'Luas Permukaan dan Volume Prisma/Limas',
                'description' => 'Menghitung luas sisi, luas selimut, dan volume kubus, balok, prisma, serta limas.',
                'sort_order' => 1,
            ]
        );

        $skillBrsd02 = Skill::query()->updateOrCreate(
            ['code' => 'MAT-BRSD-02'],
            [
                'topic_id' => $topicBrsd->id,
                'name' => 'Jarak Titik, Garis, dan Bidang',
                'description' => 'Menentukan diagonal sisi, diagonal ruang, serta jarak proyeksi dalam kubus dan balok.',
                'sort_order' => 2,
            ]
        );

        $skillSpltv01 = Skill::query()->updateOrCreate(
            ['code' => 'MAT-SPLTV-01'],
            [
                'topic_id' => $topicSpltv->id,
                'name' => 'Penyelesaian Aljabar SPLTV',
                'description' => 'Menyelesaikan SPLTV memakai eliminasi, substitusi, dan sistem simetris.',
                'sort_order' => 1,
            ]
        );

        $skillSpltv02 = Skill::query()->updateOrCreate(
            ['code' => 'MAT-SPLTV-02'],
            [
                'topic_id' => $topicSpltv->id,
                'name' => 'Pemodelan Masalah Kontekstual SPLTV',
                'description' => 'Menyusun persamaan dari soal cerita harga, umur, dan laju kerja bersama.',
                'sort_order' => 2,
            ]
        );

        $skillStat02->prerequisites()->syncWithoutDetaching([$skillStat01->id]);
        $skillBrsd02->prerequisites()->syncWithoutDetaching([$skillBrsd01->id]);
        $skillSpltv02->prerequisites()->syncWithoutDetaching([$skillSpltv01->id]);

        $materialStat = LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicStat->id, 'title' => 'Ringkasan Konsep Mean, Median, dan Tepi Kelas'],
            [
                'skill_id' => $skillStat01->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Langkah inti membaca tabel distribusi frekuensi: identifikasi batas bawah, tepi bawah (batas bawah dikurangi 0,5), panjang kelas p, dan frekuensi kumulatif sebelum kelas median.',
                'sort_order' => 1,
            ]
        );

        $materialBrsd = LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicBrsd->id, 'title' => 'Strategi Cepat Jarak Titik ke Garis dan Bidang Kubus'],
            [
                'skill_id' => $skillBrsd02->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Bentuk segitiga bantu terlebih dahulu untuk setiap soal jarak ruang. Pada kubus rusuk s, diagonal sisi bernilai s√2, diagonal ruang s√3, dan bidang BDG memotong EC pada rasio 1:2.',
                'sort_order' => 1,
            ]
        );

        $materialSpltv = LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicSpltv->id, 'title' => 'Pola Eliminasi Cepat dan Pemodelan Soal Cerita SPLTV'],
            [
                'skill_id' => $skillSpltv02->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Sebelum mengeliminasi penuh, cek apakah ketiga persamaan memiliki pola koefisien simetris yang bisa langsung dijumlahkan atau dikurangkan.',
                'sort_order' => 1,
            ]
        );

        $this->call(QuestionJsonSeeder::class);

        MaterialProgress::query()->updateOrCreate(
            ['student_id' => $siswa1->id, 'material_id' => $materialStat->id],
            ['completed_at' => Carbon::now()->subDays(3)]
        );

        $assignmentStat = Assignment::query()->updateOrCreate(
            ['classroom_id' => $class12->id, 'title' => 'Lembar Kerja Statistika Data Kelompok'],
            [
                'skill_id' => $skillStat01->id,
                'tutor_id' => $tutor->id,
                'instructions' => 'Kerjakan 3 soal perhitungan median dan kuartil dari tabel hasil try out kelas 12 ELC, lalu unggah foto langkah perhitungan.',
                'due_at' => Carbon::now()->addDays(4),
                'max_score' => 100,
                'rubric_json' => [
                    ['criterion' => 'Ketepatan penentuan kelas dan tepi bawah', 'weight' => 40],
                    ['criterion' => 'Langkah substitusi rumus', 'weight' => 40],
                    ['criterion' => 'Ketepatan hasil akhir dan satuan', 'weight' => 20],
                ],
            ]
        );

        $assignmentSpltv = Assignment::query()->updateOrCreate(
            ['classroom_id' => $class12->id, 'title' => 'Latihan Pemodelan Soal Cerita SPLTV'],
            [
                'skill_id' => $skillSpltv02->id,
                'tutor_id' => $tutor->id,
                'instructions' => 'Susun model persamaan tiga variabel dari 3 studi kasus kontekstual lalu selesaikan langkah eliminasi.',
                'due_at' => Carbon::now()->subDay(),
                'max_score' => 100,
                'rubric_json' => [
                    ['criterion' => 'Ketepatan pemodelan variabel', 'weight' => 50],
                    ['criterion' => 'Penyelesaian dan verifikasi hasil', 'weight' => 50],
                ],
            ]
        );

        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentStat->id, 'student_id' => $siswa1->id],
            [
                'answer_text' => 'Kelas median ditemukan pada interval 71-80 dengan Tb = 70,5 dan hasil akhir 73,0.',
                'submitted_at' => Carbon::now()->subDays(2),
                'status' => AssignmentSubmissionStatus::Graded,
                'score' => 92,
                'tutor_feedback' => 'Langkah penentuan frekuensi kumulatif sangat rapi dan tepat.',
                'graded_by' => $tutor->id,
                'graded_at' => Carbon::now()->subDay(),
            ]
        );

        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentStat->id, 'student_id' => $siswa2->id],
            [
                'answer_text' => 'Masih ragu pada perhitungan tepi bawah kelas kuartil atas.',
                'submitted_at' => Carbon::now()->subDays(2),
                'status' => AssignmentSubmissionStatus::Graded,
                'score' => 56,
                'tutor_feedback' => 'Perlu meninjau kembali rumus frekuensi kumulatif sebelum kelas kuartil.',
                'graded_by' => $tutor->id,
                'graded_at' => Carbon::now()->subDay(),
            ]
        );

        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentSpltv->id, 'student_id' => $siswa2->id],
            [
                'answer_text' => 'Terlampir langkah eliminasi sistem persamaan paket modul.',
                'submitted_at' => Carbon::now()->subHours(5),
                'status' => AssignmentSubmissionStatus::SubmittedOnTime,
            ]
        );

        // Siswa 5 (Aulia Rahma): mix of on-time graded and late submission per roadmap.
        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentStat->id, 'student_id' => $siswa5->id],
            [
                'answer_text' => 'Perhitungan mean, median, dan modus data berkelompok kelas 12 ELC.',
                'submitted_at' => Carbon::now()->subDays(2),
                'status' => AssignmentSubmissionStatus::SubmittedOnTime,
            ]
        );
        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentSpltv->id, 'student_id' => $siswa5->id],
            [
                'answer_text' => 'Dikumpulkan menyusul setelah latihan kelompok.',
                'submitted_at' => Carbon::now()->subHours(2),
                'status' => AssignmentSubmissionStatus::SubmittedLate,
            ]
        );

        if (PracticeSession::query()->count() === 0) {
            // Siswa 1 (Nadia Kusuma): unggul merata (Sudah Dikuasai >= 75%).
            $this->seedStudentAttempts($siswa1, $skillStat01, [true, true, true, true, false], Carbon::now()->subDays(5));
            $this->seedStudentAttempts($siswa1, $skillStat02, [true, true, true, true], Carbon::now()->subDays(4));
            $this->seedStudentAttempts($siswa1, $skillBrsd01, [true, true, true, true], Carbon::now()->subDays(3));
            $this->seedStudentAttempts($siswa1, $skillBrsd02, [true, true, true, false], Carbon::now()->subDays(2));
            $this->seedStudentAttempts($siswa1, $skillSpltv01, [true, true, true, true], Carbon::now()->subDays(2));
            $this->seedStudentAttempts($siswa1, $skillSpltv02, [true, true, true, false], Carbon::now()->subDay());

            // Siswa 2 (Bima Mahendra, anak ortu@konstanta.test): lemah di Statistika & SPLTV (Perlu Perhatian).
            $bimaStatSession = $this->seedStudentAttempts($siswa2, $skillStat01, [false, false, true, false, false, false], Carbon::now()->subDays(4));
            $this->seedStudentAttempts($siswa2, $skillBrsd01, [true, true, true, false], Carbon::now()->subDays(3));
            $this->seedStudentAttempts($siswa2, $skillBrsd02, [true, false, true, false], Carbon::now()->subDays(2));
            $bimaSpltvSession = $this->seedStudentAttempts($siswa2, $skillSpltv02, [false, true, false, false, false], Carbon::now()->subDay());

            // Siswa 3 (Rani Puspita): Sedang Berkembang (50%-74%).
            $this->seedStudentAttempts($siswa3, $skillStat01, [true, false, true, false], Carbon::now()->subDays(3));
            $this->seedStudentAttempts($siswa3, $skillBrsd01, [true, true, false, false], Carbon::now()->subDays(2));
            $this->seedStudentAttempts($siswa3, $skillSpltv01, [true, true, false, true, false], Carbon::now()->subDay());

            // Siswa 4 (Galih Saputra): intentionally 0 attempts to test Empty State!

            // Siswa 5 (Aulia Rahma): mixed mastery.
            $this->seedStudentAttempts($siswa5, $skillStat01, [true, true, true, true], Carbon::now()->subDays(3));
            $auliaBrsdSession = $this->seedStudentAttempts($siswa5, $skillBrsd02, [false, false, true, false], Carbon::now()->subDay());

            foreach ([$siswa1, $siswa2, $siswa3, $siswa5] as $student) {
                $masteryService->recalculateAllForStudent($student);
            }

            RemedialRecommendation::query()->create([
                'student_id' => $siswa2->id,
                'skill_id' => $skillStat01->id,
                'trigger_session_id' => $bimaStatSession?->id,
                'reason_text' => 'Skor penguasaan 17% (Perlu Perhatian); 5 dari 6 jawaban terakhir pada Mean dan Median Data Kelompok masih keliru.',
                'recommended_material_id' => $materialStat->id,
                'status' => RemedialStatus::Approved,
                'tutor_id' => $tutor->id,
                'tutor_note' => 'Tinjau kembali cara menentukan tepi bawah dan frekuensi kumulatif sebelum mengulang latihan level Sedang.',
                'decided_at' => Carbon::now()->subHours(6),
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa2->id,
                'skill_id' => $skillSpltv02->id,
                'trigger_session_id' => $bimaSpltvSession?->id,
                'reason_text' => 'Skor penguasaan 20% (Perlu Perhatian); kesulitan memodelkan soal cerita tiga variabel ke persamaan linear.',
                'recommended_material_id' => $materialSpltv->id,
                'status' => RemedialStatus::Pending,
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa5->id,
                'skill_id' => $skillBrsd02->id,
                'trigger_session_id' => $auliaBrsdSession?->id,
                'reason_text' => 'Skor penguasaan 25% (Perlu Perhatian); 3 dari 4 soal proyeksi jarak pada kubus belum tepat.',
                'recommended_material_id' => $materialBrsd->id,
                'status' => RemedialStatus::Pending,
            ]);
        }
    }

    /**
     * @param  list<bool>  $outcomes
     */
    private function seedStudentAttempts(User $student, Skill $skill, array $outcomes, Carbon $when): ?PracticeSession
    {
        $questions = Question::query()
            ->whereHas('skills', static function ($query) use ($skill): void {
                $query->where('skills.id', $skill->id);
            })
            ->with('options')
            ->limit(count($outcomes))
            ->get();

        if ($questions->isEmpty()) {
            return null;
        }

        $wrongCount = count(array_filter($outcomes, static fn (bool $result): bool => ! $result));

        $session = PracticeSession::query()->create([
            'student_id' => $student->id,
            'skill_id' => $skill->id,
            'topic_id' => $skill->topic_id,
            'mode' => PracticeMode::Adaptive,
            'current_level' => DifficultyLevel::Medium,
            'status' => $wrongCount >= 4 ? PracticeSessionStatus::NeedsRemedial : PracticeSessionStatus::Completed,
            'started_at' => $when->copy()->subMinutes(10),
            'finished_at' => $when,
        ]);

        foreach ($questions as $index => $question) {
            $isCorrect = $outcomes[$index] ?? false;
            $pickedOption = $isCorrect
                ? $question->options->firstWhere('is_correct', true)
                : $question->options->firstWhere('is_correct', false);

            QuestionAttempt::query()->create([
                'session_id' => $session->id,
                'student_id' => $student->id,
                'question_id' => $question->id,
                'difficulty_at_attempt' => $question->difficulty,
                'selected_answer_json' => ['label' => $pickedOption?->label ?? 'A'],
                'is_correct' => $isCorrect,
                'is_timeout' => false,
                'duration_seconds' => 45 + ($index * 9),
                'answered_at' => $when->copy()->subMinutes(count($outcomes) - $index),
            ]);
        }

        return $session;
    }
}
