<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Models\Subject;
use Illuminate\Http\Response;

class QuestionTemplateController extends Controller
{
    public function __invoke(): Response
    {
        $subjectCode = Subject::query()->orderBy('id')->value('code') ?? 'MAT-TKA';
        $skillCodes = Skill::query()->orderBy('code')->pluck('code')->all();

        $easySkill = $skillCodes[0] ?? 'MAT-STAT-01';
        $mediumSkill = $skillCodes[1] ?? $easySkill;
        $hardSkill = $skillCodes[2] ?? $easySkill;

        $template = [
            [
                'external_id' => 'TUTOR-MUDAH-001',
                'source' => 'local',
                'subject_code' => $subjectCode,
                'difficulty' => 'easy',
                'type' => 'mcq',
                'time_limit_seconds' => 90,
                'passage_text' => 'Tuliskan stimulus atau data pengantar soal level Mudah (opsional, boleh dikosongkan).',
                'stem' => 'Contoh soal Mudah: Tentukan nilai titik tengah dari kelas interval 61-70 pada tabel distribusi frekuensi.',
                'options' => [
                    ['label' => 'A', 'content' => '64,5', 'is_correct' => false],
                    ['label' => 'B', 'content' => '65,0', 'is_correct' => false],
                    ['label' => 'C', 'content' => '65,5', 'is_correct' => true],
                    ['label' => 'D', 'content' => '66,0', 'is_correct' => false],
                    ['label' => 'E', 'content' => '66,5', 'is_correct' => false],
                ],
                'explanation' => [
                    'key_concept' => 'Titik tengah kelas adalah setengah dari jumlah batas bawah dan batas atas.',
                    'solution_steps' => "1. Batas bawah = 61 dan batas atas = 70.\n2. Titik tengah = (61 + 70) / 2 = 131 / 2 = 65,5.",
                    'quick_trick' => 'Jumlahkan ujung interval lalu bagi dua.',
                ],
                'skill_codes' => [$easySkill],
            ],
            [
                'external_id' => 'TUTOR-SEDANG-001',
                'source' => 'local',
                'subject_code' => $subjectCode,
                'difficulty' => 'medium',
                'type' => 'mcq',
                'time_limit_seconds' => 120,
                'passage_text' => 'Sebuah kelas memiliki dua kelompok belajar: 10 siswa dengan rata-rata 72 dan 15 siswa dengan rata-rata 82.',
                'stem' => 'Contoh soal Sedang: Berapakah nilai rata-rata gabungan seluruh 25 siswa tersebut?',
                'options' => [
                    ['label' => 'A', 'content' => '76,0', 'is_correct' => false],
                    ['label' => 'B', 'content' => '77,0', 'is_correct' => false],
                    ['label' => 'C', 'content' => '78,0', 'is_correct' => true],
                    ['label' => 'D', 'content' => '79,0', 'is_correct' => false],
                    ['label' => 'E', 'content' => '80,0', 'is_correct' => false],
                ],
                'explanation' => [
                    'key_concept' => 'Rata-rata gabungan adalah jumlah total nilai seluruh kelompok dibagi total frekuensi.',
                    'solution_steps' => "1. Total nilai = 10(72) + 15(82) = 720 + 1230 = 1950.\n2. Total siswa = 10 + 15 = 25.\n3. Rata-rata gabungan = 1950 / 25 = 78,0.",
                    'quick_trick' => 'Bandingkan rasio siswa 2:3; geser 3/5 dari selisih 10 mulai dari 72 -> 72 + 6 = 78.',
                ],
                'skill_codes' => [$mediumSkill],
            ],
            [
                'external_id' => 'TUTOR-SULIT-001',
                'source' => 'local',
                'subject_code' => $subjectCode,
                'difficulty' => 'hard',
                'type' => 'true_false_matrix',
                'time_limit_seconds' => 150,
                'passage_text' => 'Diketahui kubus ABCD.EFGH dengan panjang rusuk 6 cm.',
                'stem' => 'Contoh soal Sulit (Matriks Benar/Salah): Tentukan kebenaran setiap pernyataan berikut.',
                'options' => [
                    ['label' => '1', 'content' => 'Panjang diagonal sisi AC adalah 6 akar 2 cm.', 'is_correct' => true],
                    ['label' => '2', 'content' => 'Panjang diagonal ruang AG adalah 6 akar 2 cm.', 'is_correct' => false],
                    ['label' => '3', 'content' => 'Luas permukaan seluruh kubus adalah 216 cm persegi.', 'is_correct' => true],
                ],
                'explanation' => [
                    'key_concept' => 'Pada kubus rusuk s, diagonal sisi = s akar 2, diagonal ruang = s akar 3, dan luas permukaan = 6s^2.',
                    'solution_steps' => "1. Diagonal sisi = 6 akar 2 cm (Benar).\n2. Diagonal ruang seharusnya 6 akar 3 cm (Salah).\n3. Luas permukaan = 6 x 36 = 216 cm persegi (Benar).",
                    'quick_trick' => 'Hafal tiga pola cepat kubus: sisi s akar 2, ruang s akar 3, luas 6s^2.',
                ],
                'skill_codes' => array_values(array_unique([$hardSkill, $easySkill])),
            ],
        ];

        $json = json_encode($template, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response($json === false ? '[]' : $json."\n", 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-soal-konstanta.json"',
        ]);
    }
}
