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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LmsCoreSeeder extends Seeder
{
    /** @var array<int, Collection<int, Question>> */
    private array $questionsBySkillId = [];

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

        // Siswa 1 (Nadia Kusuma): unggul pada seluruh tugas.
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

        // Siswa 3 (Rani Puspita): Sedang Berkembang.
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

        // Siswa 4 (Galih Saputra): Nilai Rendah & Remedial Aktif.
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

        // Siswa 5 (Aulia Rahma): tepat waktu dan terlambat.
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
            // Each student gets 18 assessed skills (2-3 per Materi across all 7 UTBK-SNBT subtests).
            $high = [[true, true, false, true], [true, true, true, true, true]];       // 75 -> 89 (+14) Tuntas
            $veryHigh = [[true, true, true, true], [true, true, true, true, true]];    // 100 -> 100 (0) Tuntas
            $good = [[true, false, true, true], [true, true, true, true, false]];      // 75 -> 78 (+3) Tuntas
            $midUp = [[true, false, true, false], [true, true, true, false, true]];    // 50 -> 67 (+17) Berkembang
            $midSteady = [[true, false, true, false], [true, false, true, true, false]]; // 50 -> 56 (+6) Berkembang
            $midDip = [[true, true, false, true], [true, false, false, true, false]];  // 75 -> 56 (-19) Berkembang
            $low = [[true, false, false, false], [false, false, true, false, false]];  // 25 -> 22 (-3) Perlu Perhatian
            $lowMid = [[false, true, false, true], [false, true, false, false, true]]; // 50 -> 44 (-6) Perlu Perhatian
            $veryLow = [[false, true, false, false], [false, false, false, true, false, false]]; // 25 -> 20 (-5) Perlu Perhatian

            $plans = [
                // 1. Nadia Kusuma (siswa1): Unggul merata (16/18 tuntas, 2 berkembang).
                [$siswa1, [
                    'PU-SBK' => $high, 'PU-KSP' => $good, 'PU-ANL' => $midUp,
                    'PPU-SIN' => $veryHigh, 'PPU-IDP' => $high,
                    'PBM-KEF' => $high, 'PBM-EJK' => $good, 'PBM-SMP' => $high,
                    'PK-BIL' => $high, 'PK-ALJ' => $good,
                    'LBI-MTU' => $veryHigh, 'LBI-MKK' => $high, 'LBI-ISB' => $good,
                    'LBE-MTU' => $good, 'LBE-MKK' => $high,
                    'PM-STD' => $high, 'PM-BIL' => $good, 'PM-PLG' => $midUp,
                ]],
                // 2. Bima Mahendra (siswa2): Campuran Tinggi/Sedang/Rendah + Remedial Approved & Pending.
                [$siswa2, [
                    'PU-SBK' => $good, 'PU-KSP' => $midUp, 'PU-ANL' => $midSteady,
                    'PPU-SIN' => $high, 'PPU-IDP' => $good,
                    'PBM-KEF' => $good, 'PBM-EJK' => $midUp, 'PBM-SMP' => $midSteady,
                    'PK-BIL' => $midSteady, 'PK-ALJ' => $low,
                    'LBI-MTU' => $high, 'LBI-MKK' => $good, 'LBI-ISB' => $midUp,
                    'LBE-MTU' => $midUp, 'LBE-MKK' => $midSteady,
                    'PM-BIL' => $midUp, 'PM-PRB' => $lowMid, 'PM-STD' => $veryLow,
                ]],
                // 3. Rani Puspita (siswa3): Sedang Berkembang dominan + beberapa tuntas dan 2 rendah.
                [$siswa3, [
                    'PU-SBK' => $midUp, 'PU-ANL' => $midSteady, 'PU-SML' => $midDip,
                    'PPU-IDP' => $good, 'PPU-MBK' => $midUp,
                    'PBM-EJK' => $high, 'PBM-KPW' => $good, 'PBM-KEF' => $midUp,
                    'PK-BIL' => $midSteady, 'PK-GEO' => $lowMid,
                    'LBI-MTU' => $good, 'LBI-ISB' => $midUp, 'LBI-TEK' => $midSteady,
                    'LBE-ISB' => $midUp, 'LBE-MTU' => $midSteady,
                    'PM-ARS' => $lowMid, 'PM-PBL' => $midSteady, 'PM-STD' => $midUp,
                ]],
                // 4. Galih Saputra (siswa4): Nilai Rendah & Remedial Aktif (1 tuntas, banyak Perlu Perhatian).
                [$siswa4, [
                    'PU-SML' => $low, 'PU-SBK' => $lowMid, 'PU-ARD' => $midSteady,
                    'PPU-MBK' => $midSteady, 'PPU-KSW' => $lowMid,
                    'PBM-SMP' => $good, 'PBM-EJK' => $midSteady, 'PBM-KEF' => $lowMid,
                    'PK-BIL' => $veryLow, 'PK-ALJ' => $low,
                    'LBI-TEK' => $lowMid, 'LBI-MTU' => $midSteady, 'LBI-BAR' => $low,
                    'LBE-MKK' => $low, 'LBE-MTU' => $lowMid,
                    'PM-PRB' => $veryLow, 'PM-BIL' => $lowMid, 'PM-HMP' => $low,
                ]],
                // 5. Aulia Rahma (siswa5): Kontras (Tinggi di Literasi/Verbal, Rendah + Remedial di Kuantitatif).
                [$siswa5, [
                    'PU-KSP' => $good, 'PU-SBK' => $midUp, 'PU-KNT' => $midDip,
                    'PPU-HAP' => $high, 'PPU-SIN' => $good,
                    'PBM-KPW' => $high, 'PBM-MBK' => $good, 'PBM-IDP' => $high,
                    'PK-GEO' => $low, 'PK-STP' => $lowMid,
                    'LBI-BAR' => $veryHigh, 'LBI-NTS' => $high, 'LBI-BUL' => $good,
                    'LBE-BAR' => $high, 'LBE-TPI' => $good,
                    'PM-BDR' => $low, 'PM-GSP' => $lowMid, 'PM-DKT' => $midSteady,
                ]],
            ];

            // Pre-load 12 questions per used skill in one pass so seeding 180 sessions stays under 2 seconds.
            $usedSkillIds = collect($plans)
                ->flatMap(static fn (array $p): array => array_keys($p[1]))
                ->unique()
                ->map(static fn (string $code): int => (int) $skills[$code]->id)
                ->values()
                ->all();

            $this->preloadQuestionsForSkills($usedSkillIds);

            $trackedSessions = [];

            foreach ($plans as [$student, $skillPlan]) {
                $dayOffset = 1;
                foreach ($skillPlan as $code => [$firstOutcomes, $secondOutcomes]) {
                    $skill = $skills[$code];
                    $latestSession = $this->seedProgressiveSkill(
                        $student,
                        $skill,
                        $firstOutcomes,
                        $secondOutcomes,
                        $masteryService,
                        ($dayOffset % 6) + 1
                    );
                    $trackedSessions[$student->id.'|'.$code] = $latestSession;
                    $dayOffset++;
                }
            }

            // Remedial recommendations: mix of Approved, Adjusted (visible to Parents), and Pending (active Tutor Queue).
            RemedialRecommendation::query()->create([
                'student_id' => $siswa2->id,
                'skill_id' => $skills['PM-STD']->id,
                'trigger_session_id' => $trackedSessions[$siswa2->id.'|PM-STD']?->id,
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
                'trigger_session_id' => $trackedSessions[$siswa2->id.'|PK-ALJ']?->id,
                'reason_text' => 'Skor penguasaan rendah (Perlu Perhatian); kesulitan memodelkan fungsi dan persamaan aljabar.',
                'recommended_material_id' => $materialSpltv?->id,
                'status' => RemedialStatus::Pending,
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa4->id,
                'skill_id' => $skills['PU-SML']->id,
                'trigger_session_id' => $trackedSessions[$siswa4->id.'|PU-SML']?->id,
                'reason_text' => 'Skor penguasaan 22% (Perlu Perhatian); masih sering membalik arah implikasi pada soal silogisme logis.',
                'recommended_material_id' => $materialPu?->id,
                'status' => RemedialStatus::Approved,
                'tutor_id' => $tutor->id,
                'tutor_note' => 'Pelajari ulang panduan Modus Ponens dan Modus Tollens, lalu ulangi latihan mulai dari level Mudah.',
                'decided_at' => Carbon::now()->subHours(8),
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa4->id,
                'skill_id' => $skills['PK-BIL']->id,
                'trigger_session_id' => $trackedSessions[$siswa4->id.'|PK-BIL']?->id,
                'reason_text' => 'Melampaui batas kesalahan pada sesi adaptif Bilangan (Perlu Perhatian).',
                'recommended_material_id' => $materialBil?->id,
                'status' => RemedialStatus::Pending,
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa4->id,
                'skill_id' => $skills['PM-PRB']->id,
                'trigger_session_id' => $trackedSessions[$siswa4->id.'|PM-PRB']?->id,
                'reason_text' => 'Kesulitan membedakan perbandingan senilai dan berbalik nilai (Perlu Perhatian).',
                'recommended_material_id' => $materialPrb?->id,
                'status' => RemedialStatus::Pending,
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa5->id,
                'skill_id' => $skills['PK-GEO']->id,
                'trigger_session_id' => $trackedSessions[$siswa5->id.'|PK-GEO']?->id,
                'reason_text' => 'Skor penguasaan rendah pada Geometri (Perlu Perhatian); 4 dari 5 jawaban terakhir belum tepat.',
                'recommended_material_id' => $materialBrsd?->id,
                'status' => RemedialStatus::Pending,
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $siswa5->id,
                'skill_id' => $skills['PM-BDR']->id,
                'trigger_session_id' => $trackedSessions[$siswa5->id.'|PM-BDR']?->id,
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
     * @param  list<int>  $skillIds
     */
    private function preloadQuestionsForSkills(array $skillIds): void
    {
        $pivotRows = DB::table('question_skill')
            ->whereIn('skill_id', $skillIds)
            ->orderBy('question_id')
            ->get(['skill_id', 'question_id'])
            ->groupBy('skill_id');

        $neededQuestionIds = [];
        $idsPerSkill = [];

        foreach ($skillIds as $skillId) {
            $qIds = ($pivotRows->get($skillId) ?? collect())
                ->pluck('question_id')
                ->take(12)
                ->map(static fn ($id): int => (int) $id)
                ->all();
            $idsPerSkill[$skillId] = $qIds;
            foreach ($qIds as $qId) {
                $neededQuestionIds[$qId] = true;
            }
        }

        $questionsById = Question::query()
            ->whereIn('id', array_keys($neededQuestionIds))
            ->with('options')
            ->get()
            ->keyBy('id');

        foreach ($idsPerSkill as $skillId => $qIds) {
            $this->questionsBySkillId[$skillId] = collect($qIds)
                ->map(static fn (int $qId) => $questionsById->get($qId))
                ->filter()
                ->values();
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
        $questions = ($this->questionsBySkillId[$skill->id] ?? collect())
            ->slice($offset, count($outcomes))
            ->values();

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

        $rows = [];
        $now = Carbon::now()->toDateTimeString();

        foreach ($questions as $index => $question) {
            $isCorrect = $outcomes[$index] ?? false;
            $pickedOption = $isCorrect
                ? $question->options->firstWhere('is_correct', true)
                : $question->options->firstWhere('is_correct', false);

            $rows[] = [
                'session_id' => $session->id,
                'student_id' => $student->id,
                'question_id' => $question->id,
                'difficulty_at_attempt' => $question->difficulty->value,
                'selected_answer_json' => json_encode(['label' => $pickedOption?->label ?? 'A']),
                'is_correct' => $isCorrect,
                'is_timeout' => false,
                'duration_seconds' => 42 + ($index * 8),
                'answered_at' => $when->copy()->subMinutes(count($outcomes) - $index)->toDateTimeString(),
                'created_at' => $now,
            ];
        }

        QuestionAttempt::query()->insert($rows);

        return $session;
    }
}
