<?php

namespace Database\Seeders;

use App\Enums\AssignmentSubmissionStatus;
use App\Enums\DifficultyLevel;
use App\Enums\MaterialType;
use App\Enums\PracticeMode;
use App\Enums\PracticeSessionStatus;
use App\Enums\RemedialStatus;
use App\Enums\UserRole;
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
use Illuminate\Support\Facades\Hash;

class LmsCoreSeeder extends Seeder
{
    public function run(MasteryService $masteryService): void
    {
        $password = Hash::make('password');

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@konstanta.local'],
            [
                'name' => 'Admin Akademik ELC',
                'role' => UserRole::Admin,
                'password' => $password,
            ]
        );

        $tutorFarid = User::query()->updateOrCreate(
            ['email' => 'farid.tutor@konstanta.local'],
            [
                'name' => 'Farid Pratama (Tutor Matematika)',
                'role' => UserRole::Tutor,
                'password' => $password,
            ]
        );

        $tutorDina = User::query()->updateOrCreate(
            ['email' => 'dina.tutor@konstanta.local'],
            [
                'name' => 'Dina Lestari (Tutor Matematika)',
                'role' => UserRole::Tutor,
                'password' => $password,
            ]
        );

        $class10 = Classroom::query()->updateOrCreate(
            ['name' => '10 ELC A', 'academic_year' => '2026/2027'],
            ['level' => 10, 'is_active' => true]
        );
        $class11 = Classroom::query()->updateOrCreate(
            ['name' => '11 ELC A', 'academic_year' => '2026/2027'],
            ['level' => 11, 'is_active' => true]
        );
        $class12 = Classroom::query()->updateOrCreate(
            ['name' => '12 ELC A', 'academic_year' => '2026/2027'],
            ['level' => 12, 'is_active' => true]
        );

        $class10->members()->syncWithoutDetaching([$tutorDina->id => ['member_type' => 'tutor']]);
        $class11->members()->syncWithoutDetaching([$tutorDina->id => ['member_type' => 'tutor']]);
        $class12->members()->syncWithoutDetaching([
            $tutorFarid->id => ['member_type' => 'tutor'],
            $tutorDina->id => ['member_type' => 'tutor'],
        ]);

        $studentSpecs = [
            ['code' => 'ELC12-001', 'name' => 'Nadia Kusuma', 'email' => 'nadia.elc@konstanta.local', 'class' => $class12],
            ['code' => 'ELC12-002', 'name' => 'Bima Mahendra', 'email' => 'bima.elc@konstanta.local', 'class' => $class12],
            ['code' => 'ELC12-003', 'name' => 'Rani Puspita', 'email' => 'rani.elc@konstanta.local', 'class' => $class12],
            ['code' => 'ELC12-004', 'name' => 'Galih Saputra', 'email' => 'galih.elc@konstanta.local', 'class' => $class12],
            ['code' => 'ELC12-005', 'name' => 'Aulia Rahma', 'email' => 'aulia.elc@konstanta.local', 'class' => $class12],
            ['code' => 'ELC11-001', 'name' => 'Fajar Nugroho', 'email' => 'fajar.elc@konstanta.local', 'class' => $class11],
            ['code' => 'ELC11-002', 'name' => 'Salsabila Putri', 'email' => 'salsa.elc@konstanta.local', 'class' => $class11],
            ['code' => 'ELC11-003', 'name' => 'Rizky Ramadhan', 'email' => 'rizky.elc@konstanta.local', 'class' => $class11],
            ['code' => 'ELC10-001', 'name' => 'Intan Permata', 'email' => 'intan.elc@konstanta.local', 'class' => $class10],
            ['code' => 'ELC10-002', 'name' => 'Dimas Pratama', 'email' => 'dimas.elc@konstanta.local', 'class' => $class10],
        ];

        $students = [];

        foreach ($studentSpecs as $spec) {
            $student = User::query()->updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'role' => UserRole::Student,
                    'student_code' => $spec['code'],
                    'password' => $password,
                ]
            );
            $spec['class']->members()->syncWithoutDetaching([$student->id => ['member_type' => 'student']]);
            $students[$spec['code']] = $student;
        }

        $parentSpecs = [
            ['name' => 'Ibu Ratna Wijaya', 'email' => 'ratna.ortu@konstanta.local', 'children' => ['ELC12-001']],
            ['name' => 'Bapak Hendra Mahendra', 'email' => 'hendra.ortu@konstanta.local', 'children' => ['ELC12-002', 'ELC10-001']],
            ['name' => 'Ibu Sri Handayani', 'email' => 'sri.ortu@konstanta.local', 'children' => ['ELC12-003']],
        ];

        foreach ($parentSpecs as $spec) {
            $parent = User::query()->updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'role' => UserRole::Parent,
                    'password' => $password,
                ]
            );

            foreach ($spec['children'] as $childCode) {
                $parent->children()->syncWithoutDetaching([
                    $students[$childCode]->id => ['relationship_label' => 'Orang Tua'],
                ]);
            }
        }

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
                'created_by' => $tutorFarid->id,
                'type' => MaterialType::Article,
                'content' => 'Langkah inti membaca tabel distribusi frekuensi: identifikasi batas bawah, tepi bawah (batas bawah dikurangi 0,5), panjang kelas p, dan frekuensi kumulatif sebelum kelas median.',
                'sort_order' => 1,
            ]
        );

        $materialBrsd = LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicBrsd->id, 'title' => 'Strategi Cepat Jarak Titik ke Garis dan Bidang Kubus'],
            [
                'skill_id' => $skillBrsd02->id,
                'created_by' => $tutorFarid->id,
                'type' => MaterialType::Article,
                'content' => 'Bentuk segitiga bantu terlebih dahulu untuk setiap soal jarak ruang. Pada kubus rusuk s, diagonal sisi bernilai s√2, diagonal ruang s√3, dan bidang BDG memotong EC pada rasio 1:2.',
                'sort_order' => 1,
            ]
        );

        $materialSpltv = LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicSpltv->id, 'title' => 'Pola Eliminasi Cepat dan Pemodelan Soal Cerita SPLTV'],
            [
                'skill_id' => $skillSpltv02->id,
                'created_by' => $tutorDina->id,
                'type' => MaterialType::Article,
                'content' => 'Sebelum mengeliminasi penuh, cek apakah ketiga persamaan memiliki pola koefisien simetris yang bisa langsung dijumlahkan atau dikurangkan.',
                'sort_order' => 1,
            ]
        );

        // Import 45 dummy questions before seeding realistic attempts so masteries are computed from real event logs.
        $this->call(QuestionJsonSeeder::class);

        $nadia = $students['ELC12-001'];
        $bima = $students['ELC12-002'];
        $rani = $students['ELC12-003'];

        MaterialProgress::query()->updateOrCreate(
            ['student_id' => $nadia->id, 'material_id' => $materialStat->id],
            ['completed_at' => Carbon::now()->subDays(3)]
        );

        $assignmentStat = Assignment::query()->updateOrCreate(
            ['classroom_id' => $class12->id, 'title' => 'Lembar Kerja Statistika Data Kelompok'],
            [
                'skill_id' => $skillStat01->id,
                'tutor_id' => $tutorFarid->id,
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

        $assignmentBrsd = Assignment::query()->updateOrCreate(
            ['classroom_id' => $class12->id, 'title' => 'Sketsa Proyeksi Jarak pada Kubus'],
            [
                'skill_id' => $skillBrsd02->id,
                'tutor_id' => $tutorFarid->id,
                'instructions' => 'Buat sketsa segitiga bantu untuk menentukan jarak titik C ke garis FH dan bidang BDG pada kubus.',
                'due_at' => Carbon::now()->addDays(2),
                'max_score' => 100,
                'rubric_json' => [
                    ['criterion' => 'Ketepatan sketsa segitiga bantu', 'weight' => 50],
                    ['criterion' => 'Perhitungan Pythagoras dan rasio', 'weight' => 50],
                ],
            ]
        );

        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentStat->id, 'student_id' => $nadia->id],
            [
                'answer_text' => 'Kelas median ditemukan pada interval 71-80 dengan Tb = 70,5 dan hasil akhir 73,0.',
                'submitted_at' => Carbon::now()->subDays(2),
                'status' => AssignmentSubmissionStatus::Graded,
                'score' => 88,
                'tutor_feedback' => 'Langkah penentuan frekuensi kumulatif sudah rapi dan tepat.',
                'graded_by' => $tutorFarid->id,
                'graded_at' => Carbon::now()->subDay(),
            ]
        );

        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentBrsd->id, 'student_id' => $nadia->id],
            [
                'answer_text' => 'Terlampir sketsa segitiga CFH sama sisi dengan tinggi 3√6 cm.',
                'submitted_at' => Carbon::now()->subHours(6),
                'status' => AssignmentSubmissionStatus::SubmittedOnTime,
            ]
        );

        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignmentStat->id, 'student_id' => $bima->id],
            [
                'answer_text' => 'Jawaban sedang diperiksa ulang pada bagian kuartil atas.',
                'submitted_at' => Carbon::now()->subHours(10),
                'status' => AssignmentSubmissionStatus::SubmittedOnTime,
            ]
        );

        if (PracticeSession::query()->count() === 0) {
            $this->seedStudentAttempts($nadia, $skillStat01, [true, true, true, true, false], Carbon::now()->subDays(4));
            $this->seedStudentAttempts($nadia, $skillStat02, [true, true, false, true, false], Carbon::now()->subDays(3));
            $this->seedStudentAttempts($nadia, $skillBrsd01, [true, true, true, true], Carbon::now()->subDays(2));
            $nadiaBrsd02Session = $this->seedStudentAttempts($nadia, $skillBrsd02, [false, false, true, false, false], Carbon::now()->subDay());
            $this->seedStudentAttempts($nadia, $skillSpltv01, [true, true, true, false], Carbon::now()->subDays(5));
            $this->seedStudentAttempts($nadia, $skillSpltv02, [true, false, true, false], Carbon::now()->subDays(2));

            $bimaStatSession = $this->seedStudentAttempts($bima, $skillStat01, [false, false, true, false, false, false], Carbon::now()->subDays(2));
            $this->seedStudentAttempts($bima, $skillSpltv01, [true, true, true, true], Carbon::now()->subDays(3));

            $raniSpltvSession = $this->seedStudentAttempts($rani, $skillSpltv02, [false, true, false, false, false], Carbon::now()->subDay());
            $this->seedStudentAttempts($rani, $skillStat01, [true, true, false, true], Carbon::now()->subDays(2));

            foreach ([$nadia, $bima, $rani] as $student) {
                $masteryService->recalculateAllForStudent($student);
            }

            RemedialRecommendation::query()->create([
                'student_id' => $nadia->id,
                'skill_id' => $skillBrsd02->id,
                'trigger_session_id' => $nadiaBrsd02Session?->id,
                'reason_text' => 'Skor penguasaan 20% (Perlu Perhatian); 4 dari 5 jawaban terakhir pada keterampilan Jarak Titik, Garis, dan Bidang masih keliru.',
                'recommended_material_id' => $materialBrsd->id,
                'status' => RemedialStatus::Approved,
                'tutor_id' => $tutorFarid->id,
                'tutor_note' => 'Tinjau kembali pola segitiga bantu pada kubus sebelum mengulang latihan level Sedang.',
                'decided_at' => Carbon::now()->subHours(5),
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $bima->id,
                'skill_id' => $skillStat01->id,
                'trigger_session_id' => $bimaStatSession?->id,
                'reason_text' => 'Skor penguasaan 16,67% (Perlu Perhatian); terdapat 5 kesalahan pada sesi latihan Mean dan Median Data Kelompok.',
                'recommended_material_id' => $materialStat->id,
                'status' => RemedialStatus::Pending,
            ]);

            RemedialRecommendation::query()->create([
                'student_id' => $rani->id,
                'skill_id' => $skillSpltv02->id,
                'trigger_session_id' => $raniSpltvSession?->id,
                'reason_text' => 'Skor penguasaan 20% (Perlu Perhatian); kesulitan mengubah soal cerita ke dalam model tiga variabel.',
                'recommended_material_id' => $materialSpltv->id,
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
