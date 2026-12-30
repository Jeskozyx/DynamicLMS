<?php

namespace Database\Seeders;

use App\Enums\AssignmentSubmissionStatus;
use App\Enums\DifficultyLevel;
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
use App\Models\User;
use App\Services\Mastery\MasteryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class LmsCoreSeeder extends Seeder
{
    public function run(MasteryService $masteryService): void
    {
        $this->call(CleanStartSeeder::class);

        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $class12 = Classroom::query()->where('name', '12 ELC A')->firstOrFail();

        $siswa1 = User::query()->where('email', 'siswa1@konstanta.test')->firstOrFail();
        $siswa2 = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
        $siswa3 = User::query()->where('email', 'siswa3@konstanta.test')->firstOrFail();
        $siswa4 = User::query()->where('email', 'siswa4@konstanta.test')->firstOrFail();
        $siswa5 = User::query()->where('email', 'siswa5@konstanta.test')->firstOrFail();

        $skills = Skill::query()->get()->keyBy('code');
        $materialsBySkill = LearningMaterial::query()->get()->keyBy('skill_id');

        $materialStat = $materialsBySkill->get($skills['PM-STD']->id);
        $materialBrsd = $materialsBySkill->get($skills['PK-GEO']->id);
        $materialSpltv = $materialsBySkill->get($skills['PK-ALJ']->id);
        $materialBil = $materialsBySkill->get($skills['PK-BIL']->id);
        $materialPu = $materialsBySkill->get($skills['PU-SML']->id);
        $materialPrb = $materialsBySkill->get($skills['PM-PRB']->id);

        if ($materialStat) {
            MaterialProgress::query()->updateOrCreate(
                ['student_id' => $siswa1->id, 'material_id' => $materialStat->id],
                ['completed_at' => Carbon::now()->subDays(3)]
            );
        }

        $assignmentStat = Assignment::query()->updateOrCreate(
            ['classroom_id' => $class12->id, 'title' => 'Lembar Kerja Statistika Data Kelompok'],
            [
                'skill_id' => $skills['PM-STD']->id,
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
                'skill_id' => $skills['PK-ALJ']->id,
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

        // Siswa 1 (Nadia Kusuma): tinggi / unggul pada seluruh tugas.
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
            ['assignment_id' => $assignmentSpltv->id, 'student_id' => $siswa1->id],
            [
                'answer_text' => 'Model 3 persamaan terverifikasi dengan eliminasi simetris dan pengecekan ulang nilai x, y, z.',
                'submitted_at' => Carbon::now()->subDays(2),
                'status' => AssignmentSubmissionStatus::Graded,
                'score' => 95,
                'tutor_feedback' => 'Sangat konsisten, siap naik ke paket simulasi level Sulit.',
                'graded_by' => $tutor->id,
                'graded_at' => Carbon::now()->subDay(),
            ]
        );

        // Siswa 2 (Bima Mahendra): campuran nilai rendah + tugas baru masuk.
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

        // Siswa 3 (Rani Puspita): profil Sedang Berkembang.
        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentStat->id, 'student_id' => $siswa3->id],
            [
                'answer_text' => 'Menghitung mean menggunakan titik tengah interval; bagian kuartil masih sedikit keliru pada frekuensi kumulatif.',
                'submitted_at' => Carbon::now()->subDays(2),
                'status' => AssignmentSubmissionStatus::Graded,
                'score' => 74,
                'tutor_feedback' => 'Pemahaman konsep sudah baik, tinggal perkuat ketelitian menghitung tepi bawah.',
                'graded_by' => $tutor->id,
                'graded_at' => Carbon::now()->subDay(),
            ]
        );
        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentSpltv->id, 'student_id' => $siswa3->id],
            [
                'answer_text' => 'Penyelesaian soal cerita SPLTV nomor 1 sampai 3.',
                'submitted_at' => Carbon::now()->subHours(10),
                'status' => AssignmentSubmissionStatus::SubmittedOnTime,
            ]
        );

        // Siswa 4 (Galih Saputra): profil Nilai Rendah & Remedial Aktif.
        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentStat->id, 'student_id' => $siswa4->id],
            [
                'answer_text' => 'Baru menyelesaikan soal nomor 1; masih bingung menentukan panjang kelas interval.',
                'submitted_at' => Carbon::now()->subDays(2),
                'status' => AssignmentSubmissionStatus::Graded,
                'score' => 44,
                'tutor_feedback' => 'Jadwalkan pendampingan remedial intensif untuk fondasi tabel frekuensi dan operasi hitung.',
                'graded_by' => $tutor->id,
                'graded_at' => Carbon::now()->subDay(),
            ]
        );
        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentSpltv->id, 'student_id' => $siswa4->id],
            [
                'answer_text' => 'Dikumpulkan menyusul setelah sesi diskusi tambahan.',
                'submitted_at' => Carbon::now()->subHours(3),
                'status' => AssignmentSubmissionStatus::SubmittedLate,
            ]
        );

        // Siswa 5 (Aulia Rahma): mix of on-time and late submission.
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
            // 1. Siswa 1 (Nadia Kusuma) -> TINGGI / UNGGUL di seluruh 7 Materi (OVR ~88, delta positif).
            $this->seedProgressiveSkill($siswa1, $skills['PU-SBK'], [true, true, false, true], [true, true, true, true, true], $masteryService, 6);
            $this->seedProgressiveSkill($siswa1, $skills['PPU-SIN'], [true, true, true, false], [true, true, true, true, true], $masteryService, 5);
            $this->seedProgressiveSkill($siswa1, $skills['PBM-KEF'], [true, false, true, true], [true, true, true, true, true], $masteryService, 4);
            $this->seedProgressiveSkill($siswa1, $skills['PK-BIL'], [true, true, true, false], [true, true, true, true, true], $masteryService, 3);
            $this->seedProgressiveSkill($siswa1, $skills['LBI-MTU'], [true, true, true, true], [true, true, true, true, true], $masteryService, 3);
            $this->seedProgressiveSkill($siswa1, $skills['LBE-MTU'], [true, true, false, true], [true, true, true, true, false], $masteryService, 2);
            $this->seedProgressiveSkill($siswa1, $skills['PM-STD'], [true, true, false, true], [true, true, true, true, true], $masteryService, 1);

            // 2. Siswa 2 (Bima Mahendra, ortu@konstanta.test) -> CAMPURAN (Tinggi di PPU/LBI, Sedang di PU/PBM/LBE, Rendah + Remedial di PM/PK).
            $this->seedProgressiveSkill($siswa2, $skills['PPU-SIN'], [true, false, true, true], [true, true, true, true, true], $masteryService, 6);
            $this->seedProgressiveSkill($siswa2, $skills['LBI-MTU'], [true, true, false, true], [true, true, true, true, false], $masteryService, 5);
            $this->seedProgressiveSkill($siswa2, $skills['PU-SBK'], [true, false, true, false], [true, true, true, false], $masteryService, 4);
            $this->seedProgressiveSkill($siswa2, $skills['PBM-KEF'], [true, false, false, true], [true, true, false, true], $masteryService, 3);
            $this->seedProgressiveSkill($siswa2, $skills['LBE-MTU'], [true, false, true, false], [true, true, false, true], $masteryService, 3);
            $bimaStatSession = $this->seedProgressiveSkill($siswa2, $skills['PM-STD'], [false, true, false, false], [false, false, false, true, false, false], $masteryService, 2);
            $bimaSpltvSession = $this->seedProgressiveSkill($siswa2, $skills['PK-ALJ'], [true, false, false, false], [false, false, false, false, true], $masteryService, 1);

            // 3. Siswa 3 (Rani Puspita, ortu3@konstanta.test) -> SEDANG BERKEMBANG (50-74%) di mayoritas subtes + 1 Tuntas (PBM).
            $this->seedProgressiveSkill($siswa3, $skills['PU-ANL'], [true, false, false, true], [true, true, true, false], $masteryService, 6);
            $this->seedProgressiveSkill($siswa3, $skills['PPU-IDP'], [true, false, true, false], [true, true, false, true], $masteryService, 5);
            $this->seedProgressiveSkill($siswa3, $skills['PBM-EJK'], [true, true, false, true], [true, true, true, true, false], $masteryService, 4);
            $this->seedProgressiveSkill($siswa3, $skills['PK-BIL'], [false, true, true, false], [true, false, true, true], $masteryService, 3);
            $this->seedProgressiveSkill($siswa3, $skills['LBI-ISB'], [true, false, true, false], [true, true, true, false], $masteryService, 2);
            $this->seedProgressiveSkill($siswa3, $skills['LBE-ISB'], [true, false, true, false], [true, false, true, true], $masteryService, 2);
            $this->seedProgressiveSkill($siswa3, $skills['PM-ARS'], [false, true, false, true], [true, false, true, false], $masteryService, 1);

            // 4. Siswa 4 (Galih Saputra, ortu4@konstanta.test) -> RENDAH & REMEDIAL AKTIF di beberapa materi utama.
            $galihPuSession = $this->seedProgressiveSkill($siswa4, $skills['PU-SML'], [false, true, false, false], [false, false, true, false, false], $masteryService, 6);
            $this->seedProgressiveSkill($siswa4, $skills['PPU-MBK'], [false, true, false, true], [true, false, true, false], $masteryService, 5);
            $this->seedProgressiveSkill($siswa4, $skills['PBM-SMP'], [true, false, true, false], [true, false, true, true], $masteryService, 4);
            $galihPkSession = $this->seedProgressiveSkill($siswa4, $skills['PK-BIL'], [false, false, true, false], [false, false, false, false, true, false], $masteryService, 3);
            $this->seedProgressiveSkill($siswa4, $skills['LBI-TEK'], [false, true, false, false], [true, false, false, true, false], $masteryService, 2);
            $this->seedProgressiveSkill($siswa4, $skills['LBE-MKK'], [false, false, true, false], [false, true, false, false], $masteryService, 2);
            $galihPmSession = $this->seedProgressiveSkill($siswa4, $skills['PM-PRB'], [false, true, false, false], [false, false, false, false, false, true], $masteryService, 1);

            // 5. Siswa 5 (Aulia Rahma, ortu5@konstanta.test) -> KONTRAS (Sangat Tinggi di Literasi, Rendah + Remedial di Kuantitatif).
            $this->seedProgressiveSkill($siswa5, $skills['LBI-BAR'], [true, true, true, false], [true, true, true, true, true], $masteryService, 6);
            $this->seedProgressiveSkill($siswa5, $skills['LBE-BAR'], [true, true, false, true], [true, true, true, true, true], $masteryService, 5);
            $this->seedProgressiveSkill($siswa5, $skills['PBM-KPW'], [true, false, true, true], [true, true, true, true, false], $masteryService, 4);
            $this->seedProgressiveSkill($siswa5, $skills['PPU-HAP'], [true, true, false, true], [true, true, true, true, false], $masteryService, 3);
            $this->seedProgressiveSkill($siswa5, $skills['PU-KSP'], [true, false, true, false], [true, true, true, false], $masteryService, 3);
            $auliaGeoSession = $this->seedProgressiveSkill($siswa5, $skills['PK-GEO'], [true, false, false, false], [false, false, false, true, false], $masteryService, 2);
            $auliaBdrSession = $this->seedProgressiveSkill($siswa5, $skills['PM-BDR'], [false, true, false, false], [false, false, true, false, false], $masteryService, 1);

            // Remedial recommendations: mix of Approved, Adjusted (visible to Parents), and Pending (active Tutor Queue).
            RemedialRecommendation::query()->create([
                'student_id' => $siswa2->id,
                'skill_id' => $skills['PM-STD']->id,
                'trigger_session_id' => $bimaStatSession?->id,
                'reason_text' => 'Skor penguasaan di bawah 50% (Perlu Perhatian); mayoritas jawaban terakhir pada Statistika Deskriptif masih keliru.',
                'recommended_material_id' => $materialStat?->id,
                'status' => RemedialStatus::Approved,
                'tutor_id' => $tutor->id,
                'tutor_note' => 'Tinjau kembali cara menentukan tepi bawah dan frekuensi kumulatif sebelum mengulang latihan level Sedang.',
                'decided_at' => Carbon::now()->subHours(6),
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa2->id,
                'skill_id' => $skills['PK-ALJ']->id,
                'trigger_session_id' => $bimaSpltvSession?->id,
                'reason_text' => 'Skor penguasaan rendah (Perlu Perhatian); kesulitan memodelkan fungsi dan persamaan aljabar.',
                'recommended_material_id' => $materialSpltv?->id,
                'status' => RemedialStatus::Pending,
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa4->id,
                'skill_id' => $skills['PU-SML']->id,
                'trigger_session_id' => $galihPuSession?->id,
                'reason_text' => 'Skor penguasaan 33% (Perlu Perhatian); masih sering membalik arah implikasi pada soal silogisme logis.',
                'recommended_material_id' => $materialPu?->id,
                'status' => RemedialStatus::Approved,
                'tutor_id' => $tutor->id,
                'tutor_note' => 'Pelajari ulang panduan Modus Ponens dan Modus Tollens, lalu ulangi latihan mulai dari level Mudah.',
                'decided_at' => Carbon::now()->subHours(8),
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa4->id,
                'skill_id' => $skills['PK-BIL']->id,
                'trigger_session_id' => $galihPkSession?->id,
                'reason_text' => 'Melampaui batas kesalahan pada sesi adaptif Bilangan (Perlu Perhatian).',
                'recommended_material_id' => $materialBil?->id,
                'status' => RemedialStatus::Pending,
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa4->id,
                'skill_id' => $skills['PM-PRB']->id,
                'trigger_session_id' => $galihPmSession?->id,
                'reason_text' => 'Kesulitan membedakan perbandingan senilai dan berbalik nilai (Perlu Perhatian).',
                'recommended_material_id' => $materialPrb?->id,
                'status' => RemedialStatus::Pending,
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa5->id,
                'skill_id' => $skills['PK-GEO']->id,
                'trigger_session_id' => $auliaGeoSession?->id,
                'reason_text' => 'Skor penguasaan rendah pada Geometri (Perlu Perhatian); 4 dari 5 jawaban terakhir belum tepat.',
                'recommended_material_id' => $materialBrsd?->id,
                'status' => RemedialStatus::Pending,
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa5->id,
                'skill_id' => $skills['PM-BDR']->id,
                'trigger_session_id' => $auliaBdrSession?->id,
                'reason_text' => 'Skor penguasaan rendah pada Bangun Datar dan Bangun Ruang (Perlu Perhatian).',
                'recommended_material_id' => $materialBrsd?->id,
                'status' => RemedialStatus::Adjusted,
                'tutor_id' => $tutor->id,
                'tutor_note' => 'Mulai dari visualisasi segitiga bantu pada kubus dan limas sebelum masuk ke soal diagonal ruang.',
                'decided_at' => Carbon::now()->subHours(4),
            ]);
        }
    }

    /**
     * Seed two chronological sessions per skill and recalculate after each so patch rating deltas are real.
     *
     * @param  list<bool>  $firstOutcomes
     * @param  list<bool>  $secondOutcomes
     */
    private function seedProgressiveSkill(
        User $student,
        Skill $skill,
        array $firstOutcomes,
        array $secondOutcomes,
        MasteryService $masteryService,
        int $daysAgo
    ): ?PracticeSession {
        $this->seedStudentAttempts($student, $skill, $firstOutcomes, Carbon::now()->subDays($daysAgo + 3), 0);
        $masteryService->recalculateForStudentSkill($student, $skill);

        $latestSession = $this->seedStudentAttempts($student, $skill, $secondOutcomes, Carbon::now()->subDays($daysAgo), count($firstOutcomes));
        $masteryService->recalculateForStudentSkill($student, $skill);

        return $latestSession;
    }

    /**
     * @param  list<bool>  $outcomes
     */
    private function seedStudentAttempts(User $student, Skill $skill, array $outcomes, Carbon $when, int $offset = 0): ?PracticeSession
    {
        $questions = Question::query()
            ->whereHas('skills', static function ($query) use ($skill): void {
                $query->where('skills.id', $skill->id);
            })
            ->with('options')
            ->orderBy('id')
            ->skip($offset)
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
            'current_level' => $wrongCount >= 4 ? DifficultyLevel::Easy : ($wrongCount <= 1 ? DifficultyLevel::Hard : DifficultyLevel::Medium),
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
                'duration_seconds' => 42 + ($index * 8),
                'answered_at' => $when->copy()->subMinutes(count($outcomes) - $index),
            ]);
        }

        return $session;
    }
}
