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
        $siswa5 = User::query()->where('email', 'siswa5@konstanta.test')->firstOrFail();

        $skills = Skill::query()->get()->keyBy('code');
        $skillStat01 = $skills->get('MAT-STAT-01');
        $skillStat02 = $skills->get('MAT-STAT-02');
        $skillBrsd01 = $skills->get('MAT-BRSD-01');
        $skillBrsd02 = $skills->get('MAT-BRSD-02');
        $skillSpltv01 = $skills->get('MAT-SPLTV-01');
        $skillSpltv02 = $skills->get('MAT-SPLTV-02');

        $materialStat = LearningMaterial::query()->where('skill_id', $skillStat01->id)->firstOrFail();
        $materialBrsd = LearningMaterial::query()->where('skill_id', $skillBrsd02->id)->firstOrFail();
        $materialSpltv = LearningMaterial::query()->where('skill_id', $skillSpltv02->id)->firstOrFail();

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
