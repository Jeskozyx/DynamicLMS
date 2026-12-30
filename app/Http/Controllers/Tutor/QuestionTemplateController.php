<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use Illuminate\Http\Response;

class QuestionTemplateController extends Controller
{
    public function __invoke(): Response
    {
        $skills = Skill::query()->with('topic.subject')->get()->keyBy('code');

        $easySkill = $skills->get('PU-SBK') ?? $skills->first();
        $mediumSkill = $skills->get('PK-ALJ') ?? $easySkill;
        $hardSkill = $skills->get('PM-STD') ?? $easySkill;

        $easyCode = $easySkill?->code ?? 'PU-SBK';
        $mediumCode = $mediumSkill?->code ?? 'PK-ALJ';
        $hardCode = $hardSkill?->code ?? 'PM-STD';

        $easySubject = $easySkill?->topic?->subject?->code ?? 'TPS';
        $mediumSubject = $mediumSkill?->topic?->subject?->code ?? 'TPS';
        $hardSubject = $hardSkill?->topic?->subject?->code ?? 'LIT';

        // Leave external_id blank so QuestionUpsertService auto-generates ELC-{MATERI}-{SUBMATERI}-{NNN}.
        $template = [
            [
                'external_id' => '',
                'source' => 'local',
                'subject_code' => $easySubject,
                'difficulty' => 'easy',
                'type' => 'mcq',
                'time_limit_seconds' => 90,
                'passage_text' => 'Setiap kali curah hujan di hulu meningkat tajam, debit air sungai utama naik dalam dua jam. Sore ini curah hujan di hulu meningkat tajam.',
                'stem' => 'Contoh soal Mudah (Penalaran Umum): Manakah akibat yang paling tepat berdasarkan pernyataan di atas?',
                'options' => [
                    ['label' => 'A', 'content' => 'Debit air sungai utama akan menurun drastis.', 'is_correct' => false],
                    ['label' => 'B', 'content' => 'Debit air sungai utama naik dalam dua jam.', 'is_correct' => true],
                    ['label' => 'C', 'content' => 'Hujan di hilir pasti berhenti pada malam hari.', 'is_correct' => false],
                    ['label' => 'D', 'content' => 'Sungai utama tidak terpengaruh oleh kondisi hulu.', 'is_correct' => false],
                    ['label' => 'E', 'content' => 'Tidak ada hubungan antara hujan dan debit air.', 'is_correct' => false],
                ],
                'explanation' => [
                    'key_concept' => 'Hubungan sebab-akibat langsung (jika P maka Q; karena P terjadi, maka Q terjadi).',
                    'solution_steps' => "1. Identifikasi sebab (P): curah hujan di hulu meningkat tajam.\n2. Identifikasi akibat (Q): debit air sungai utama naik dalam dua jam.\n3. Karena P terjadi sore ini, maka akibat Q berlaku (opsi B).",
                    'quick_trick' => 'Cocokkan langsung syarat sebab di kalimat pertama dengan fakta di kalimat kedua.',
                ],
                'skill_codes' => [$easyCode],
            ],
            [
                'external_id' => '',
                'source' => 'local',
                'subject_code' => $mediumSubject,
                'difficulty' => 'medium',
                'type' => 'mcq',
                'time_limit_seconds' => 120,
                'passage_text' => 'Diketahui fungsi linear f(x) = 3x - 4 untuk bilangan real x.',
                'stem' => 'Contoh soal Sedang (Pengetahuan Kuantitatif): Jika f(a) = 11, berapakah nilai dari 2a + 1?',
                'options' => [
                    ['label' => 'A', 'content' => '9', 'is_correct' => false],
                    ['label' => 'B', 'content' => '10', 'is_correct' => false],
                    ['label' => 'C', 'content' => '11', 'is_correct' => true],
                    ['label' => 'D', 'content' => '12', 'is_correct' => false],
                    ['label' => 'E', 'content' => '15', 'is_correct' => false],
                ],
                'explanation' => [
                    'key_concept' => 'Substitusi nilai variabel pada fungsi linear untuk mencari nilai peubah terlebih dahulu.',
                    'solution_steps' => "1. 3a - 4 = 11 -> 3a = 15 -> a = 5.\n2. Substitusi ke pertanyaan: 2a + 1 = 2(5) + 1 = 11.",
                    'quick_trick' => 'Jangan berhenti di nilai a = 5; periksa kembali ekspresi akhir yang ditanyakan (2a + 1).',
                ],
                'skill_codes' => [$mediumCode],
            ],
            [
                'external_id' => '',
                'source' => 'local',
                'subject_code' => $hardSubject,
                'difficulty' => 'hard',
                'type' => 'true_false_matrix',
                'time_limit_seconds' => 150,
                'passage_text' => 'Nilai ujian 5 siswa kelas ELC adalah 70, 75, 80, 80, dan 95.',
                'stem' => 'Contoh soal Sulit (Penalaran Matematika): Tentukan kebenaran setiap pernyataan berikut berdasarkan data tersebut.',
                'options' => [
                    ['label' => '1', 'content' => 'Rata-rata nilai kelima siswa tersebut adalah 80.', 'is_correct' => true],
                    ['label' => '2', 'content' => 'Median data tersebut lebih kecil daripada modusnya.', 'is_correct' => false],
                    ['label' => '3', 'content' => 'Jangkauan (selisih nilai terbesar dan terkecil) adalah 25.', 'is_correct' => true],
                ],
                'explanation' => [
                    'key_concept' => 'Mean = jumlah data / banyak data, median = nilai tengah terurut, modus = nilai tersering, jangkauan = maks - min.',
                    'solution_steps' => "1. Mean = (70+75+80+80+95)/5 = 400/5 = 80 (Benar).\n2. Median = 80 dan modus = 80, jadi keduanya sama bukan lebih kecil (Salah).\n3. Jangkauan = 95 - 70 = 25 (Benar).",
                    'quick_trick' => 'Urutkan data lebih dulu agar median, modus, dan jangkauan terbaca dalam sekali lihat.',
                ],
                'skill_codes' => array_values(array_unique([$hardCode, $mediumCode])),
            ],
        ];

        $json = json_encode($template, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response($json === false ? '[]' : $json."\n", 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-soal-konstanta.json"',
        ]);
    }
}
