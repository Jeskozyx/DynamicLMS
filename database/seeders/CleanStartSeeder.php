<?php

namespace Database\Seeders;

use App\Enums\MaterialType;
use App\Models\LearningMaterial;
use App\Models\Skill;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;

class CleanStartSeeder extends Seeder
{
    /**
     * Seed accounts, classrooms, the full UTBK-SNBT 2026 curriculum (docs/materi.md),
     * starter learning materials, and the 45-question bank with zero student activity history.
     */
    public function run(): void
    {
        $this->call(RoleAndUserSeeder::class);

        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();

        $curriculum = [
            [
                'code' => 'TPS',
                'name' => 'A. Tes Potensi Skolastik (TPS)',
                'description' => 'Kelompok Tes Potensi Skolastik UTBK-SNBT 2026 mencakup Penalaran Umum, PPU, PBM, dan Pengetahuan Kuantitatif.',
                'topics' => [
                    [
                        'code' => 'PU',
                        'name' => 'Penalaran Umum',
                        'description' => 'Penalaran induktif, deduktif, dan kuantitatif dasar (30 soal UTBK-SNBT).',
                        'skills' => [
                            ['code' => 'PU-SBK', 'name' => 'Sebab-akibat', 'description' => 'Mengidentifikasi hubungan kausalitas dan implikasi dari pernyataan atau wacana.'],
                            ['code' => 'PU-KSP', 'name' => 'Kesesuaian pernyataan', 'description' => 'Menilai pernyataan yang sesuai, memperkuat, atau memperlemah informasi bacaan.'],
                            ['code' => 'PU-ANL', 'name' => 'Penalaran analitik', 'description' => 'Menyelesaikan urutan posisi, syarat kondisi, dan relasi logis antar-elemen.'],
                            ['code' => 'PU-SML', 'name' => 'Simpulan logis', 'description' => 'Menarik simpulan valid menggunakan silogisme, modus ponens, tollens, dan ekuivalensi.'],
                            ['code' => 'PU-KNT', 'name' => 'Kuantitas', 'description' => 'Membandingkan dan menaksir besaran numerik dari data kontekstual.'],
                            ['code' => 'PU-HMS', 'name' => 'Hubungan matematika sederhana', 'description' => 'Membaca pola perbandingan, persentase, dan hubungan dua besaran sederhana.'],
                            ['code' => 'PU-ARD', 'name' => 'Operasi aritmetika dasar', 'description' => 'Melakukan komputasi cepat penjumlahan, pengurangan, perkalian, pembagian, dan pecahan.'],
                        ],
                    ],
                    [
                        'code' => 'PPU',
                        'name' => 'Pengetahuan & Pemahaman Umum',
                        'description' => 'Pemahaman makna kata, hubungan gagasan, dan keutuhan wacana (20 soal UTBK-SNBT).',
                        'skills' => [
                            ['code' => 'PPU-SIN', 'name' => 'Sinonim', 'description' => 'Menentukan padanan kata yang tepat sesuai konteks kalimat.'],
                            ['code' => 'PPU-IDP', 'name' => 'Ide pokok', 'description' => 'Menemukan gagasan utama paragraf dan inti pembahasan teks.'],
                            ['code' => 'PPU-MBK', 'name' => 'Makna dan bentuk kata', 'description' => 'Menganalisis imbuhan, makna denotatif/konotatif, dan perubahan kelas kata.'],
                            ['code' => 'PPU-KSW', 'name' => 'Kesesuaian wacana', 'description' => 'Menilai kecocokan pernyataan dan informasi tersurat maupun tersirat dalam wacana.'],
                            ['code' => 'PPU-HAP', 'name' => 'Hubungan antarparagraf', 'description' => 'Mengidentifikasi hubungan sebab, perbandingan, rincian, atau pertentangan antarparagraf.'],
                        ],
                    ],
                    [
                        'code' => 'PBM',
                        'name' => 'Pemahaman Bacaan & Menulis',
                        'description' => 'Kaidah penulisan baku EYD V, kalimat efektif, dan kepaduan teks (20 soal UTBK-SNBT).',
                        'skills' => [
                            ['code' => 'PBM-SMP', 'name' => 'Simpulan', 'description' => 'Merumuskan ringkasan atau simpulan menyeluruh yang mencakup seluruh isi teks.'],
                            ['code' => 'PBM-IDP', 'name' => 'Ide pokok', 'description' => 'Mengidentifikasi kalimat utama dan pikiran pokok tiap paragraf.'],
                            ['code' => 'PBM-MBK', 'name' => 'Makna dan bentuk kata', 'description' => 'Memilih bentuk kata baku, diksi tepat, dan makna bentukan sesuai kaidah KBBI.'],
                            ['code' => 'PBM-KEF', 'name' => 'Kalimat efektif', 'description' => 'Memperbaiki struktur subjek-predikat, kehematan, keparalelan, dan kelogisan kalimat.'],
                            ['code' => 'PBM-EJK', 'name' => 'Ejaan dan konjungsi', 'description' => 'Menerapkan EYD V (huruf kapital, tanda baca) dan kata hubung intra/antarkalimat.'],
                            ['code' => 'PBM-KPW', 'name' => 'Kepaduan wacana', 'description' => 'Menjaga kohesi, koherensi, dan kalimat penjelas yang padu dalam paragraf.'],
                        ],
                    ],
                    [
                        'code' => 'PK',
                        'name' => 'Pengetahuan Kuantitatif',
                        'description' => 'Konsep inti bilangan, geometri, aljabar, dan statistika kuantitatif (20 soal UTBK-SNBT).',
                        'skills' => [
                            ['code' => 'PK-BIL', 'name' => 'Bilangan', 'description' => 'Sifat bilangan bulat, pecahan, eksponen, akar, faktor, dan keterbagian.'],
                            ['code' => 'PK-GEO', 'name' => 'Geometri', 'description' => 'Sudut, bangun datar, bangun ruang, serta jarak titik, garis, dan bidang.'],
                            ['code' => 'PK-ALJ', 'name' => 'Aljabar dan fungsi', 'description' => 'Operasi aljabar, komposisi fungsi, invers, dan pemodelan sistem persamaan.'],
                            ['code' => 'PK-STP', 'name' => 'Statistika dan peluang', 'description' => 'Ukuran pemusatan/letak data (modus, kuartil), kaidah pencacahan, dan peluang.'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'LIT',
                'name' => 'B. Tes Literasi',
                'description' => 'Kelompok Tes Literasi UTBK-SNBT 2026 mencakup Literasi Bahasa Indonesia, Literasi Bahasa Inggris, dan Penalaran Matematika.',
                'topics' => [
                    [
                        'code' => 'LBI',
                        'name' => 'Literasi Bahasa Indonesia',
                        'description' => 'Analisis pemahaman mendalam berbagai genre bacaan berbahasa Indonesia (30 soal UTBK-SNBT).',
                        'skills' => [
                            ['code' => 'LBI-MTU', 'name' => 'Makna teks umum', 'description' => 'Memahami informasi eksplisit dan pesan menyeluruh bacaan umum.'],
                            ['code' => 'LBI-MKK', 'name' => 'Makna kontekstual kata', 'description' => 'Menafsirkan makna istilah dan ungkapan sesuai konteks paragraf.'],
                            ['code' => 'LBI-ISB', 'name' => 'Inti dan simpulan bacaan', 'description' => 'Menentukan gagasan inti serta menarik simpulan akurat dari teks panjang.'],
                            ['code' => 'LBI-NTS', 'name' => 'Nilai dan tema teks sastra', 'description' => 'Menganalisis amanat, nilai budaya/moral, sudut pandang, dan tema karya sastra.'],
                            ['code' => 'LBI-TPI', 'name' => 'Teks personal inspiratif', 'description' => 'Memahami gagasan, refleksi, dan sikap tokoh pada teks naratif inspiratif.'],
                            ['code' => 'LBI-TEK', 'name' => 'Teks eksplanatif', 'description' => 'Menelaah alur proses, sebab-akibat fenomena alam atau sosial dalam teks eksplanasi.'],
                            ['code' => 'LBI-BUL', 'name' => 'Bacaan ulasan', 'description' => 'Mengidentifikasi penilaian, kelebihan, dan kelemahan dalam teks resensi atau ulasan.'],
                            ['code' => 'LBI-BAR', 'name' => 'Bacaan argumentatif', 'description' => 'Mengevaluasi klaim, bukti pendukung, dan posisi penulis dalam teks argumentasi.'],
                        ],
                    ],
                    [
                        'code' => 'LBE',
                        'name' => 'Literasi Bahasa Inggris',
                        'description' => 'Pemahaman teks akademik, sastra, dan argumentatif berbahasa Inggris (20 soal UTBK-SNBT).',
                        'skills' => [
                            ['code' => 'LBE-MTU', 'name' => 'Makna teks umum', 'description' => 'Comprehending general information, specific details, and author purpose in English texts.'],
                            ['code' => 'LBE-MKK', 'name' => 'Makna kontekstual kata', 'description' => 'Inferring contextual vocabulary meaning, idioms, and pronoun references.'],
                            ['code' => 'LBE-ISB', 'name' => 'Inti dan simpulan bacaan', 'description' => 'Identifying main ideas, summaries, and logical inferences from passages.'],
                            ['code' => 'LBE-NTS', 'name' => 'Nilai dan tema teks sastra', 'description' => 'Analyzing themes, tone, character motivations, and literary values.'],
                            ['code' => 'LBE-TPI', 'name' => 'Teks personal inspiratif', 'description' => 'Interpreting personal narratives, biographies, and reflective texts.'],
                            ['code' => 'LBE-TEK', 'name' => 'Teks eksplanatif', 'description' => 'Understanding scientific and explanatory processes in English passages.'],
                            ['code' => 'LBE-BUL', 'name' => 'Bacaan ulasan', 'description' => 'Evaluating opinions, critiques, and reviewers stance in review articles.'],
                            ['code' => 'LBE-BAR', 'name' => 'Bacaan argumentatif', 'description' => 'Evaluating thesis statements, supporting evidence, and counterarguments.'],
                        ],
                    ],
                    [
                        'code' => 'PM',
                        'name' => 'Penalaran Matematika',
                        'description' => 'Penerapan konsep matematika pada masalah kontekstual kehidupan nyata (20 soal UTBK-SNBT).',
                        'skills' => [
                            ['code' => 'PM-BIL', 'name' => 'Bilangan', 'description' => 'Penerapan sifat bilangan, pecahan, persen, dan estimasi dalam konteks nyata.'],
                            ['code' => 'PM-HMP', 'name' => 'Himpunan', 'description' => 'Diagram Venn, irisan, gabungan, dan komplemen pada data survei.'],
                            ['code' => 'PM-PBL', 'name' => 'Pola bilangan', 'description' => 'Barisan dan deret aritmetika maupun geometri dalam pemodelan pertumbuhan.'],
                            ['code' => 'PM-PRB', 'name' => 'Perbandingan dan rasio', 'description' => 'Perbandingan senilai, berbalik nilai, skala, dan laju perubahan.'],
                            ['code' => 'PM-ARS', 'name' => 'Aritmetika sosial', 'description' => 'Untung, rugi, diskon bertingkat, pajak, bunga tunggal, dan angsuran.'],
                            ['code' => 'PM-ALJ', 'name' => 'Aljabar dan fungsi', 'description' => 'Pemodelan fungsi linear, kuadrat, dan optimasi nilai maksimum/minimum.'],
                            ['code' => 'PM-PPT', 'name' => 'Persamaan dan pertidaksamaan', 'description' => 'SPLDV, SPLTV, persamaan kuadrat, dan pertidaksamaan linear kontekstual.'],
                            ['code' => 'PM-PGL', 'name' => 'Persamaan garis lurus', 'description' => 'Gradien, persamaan garis, garis sejajar/tegak lurus, dan titik potong.'],
                            ['code' => 'PM-BDR', 'name' => 'Bangun datar dan bangun ruang', 'description' => 'Luas permukaan, keliling, dan volume kubus, balok, prisma, limas, dan tabung.'],
                            ['code' => 'PM-GSP', 'name' => 'Garis, sudut, dan pengukuran', 'description' => 'Hubungan sudut, kesebangunan, Pythagoras, dan konversi satuan pengukuran.'],
                            ['code' => 'PM-STD', 'name' => 'Statistika deskriptif', 'description' => 'Mean, median, distribusi frekuensi data tunggal maupun berkelompok.'],
                            ['code' => 'PM-DKT', 'name' => 'Data dan ketidakpastian', 'description' => 'Membaca grafik, diagram, jangkauan, simpangan, dan penarikan kesimpulan data.'],
                            ['code' => 'PM-PLG', 'name' => 'Peluang dan aturan pencacahan', 'description' => 'Permutasi, kombinasi, peluang kejadian majemuk, dan frekuensi harapan.'],
                        ],
                    ],
                ],
            ],
        ];

        $skillsByCode = [];
        $topicsByCode = [];
        $topicOrder = 1;

        foreach ($curriculum as $subjectSpec) {
            $subject = Subject::query()->updateOrCreate(
                ['code' => $subjectSpec['code']],
                [
                    'name' => $subjectSpec['name'],
                    'description' => $subjectSpec['description'],
                ]
            );

            foreach ($subjectSpec['topics'] as $topicSpec) {
                $topic = Topic::query()->updateOrCreate(
                    ['code' => $topicSpec['code']],
                    [
                        'subject_id' => $subject->id,
                        'name' => $topicSpec['name'],
                        'description' => $topicSpec['description'],
                        'sort_order' => $topicOrder++,
                    ]
                );
                $topicsByCode[$topic->code] = $topic;

                foreach ($topicSpec['skills'] as $skillIndex => $skillSpec) {
                    $skill = Skill::query()->updateOrCreate(
                        ['code' => $skillSpec['code']],
                        [
                            'topic_id' => $topic->id,
                            'name' => $skillSpec['name'],
                            'description' => $skillSpec['description'],
                            'sort_order' => $skillIndex + 1,
                        ]
                    );
                    $skillsByCode[$skill->code] = $skill;
                }
            }
        }

        // Core mathematical prerequisite links across the Q-Matrix.
        $skillsByCode['PK-STP']->prerequisites()->syncWithoutDetaching([$skillsByCode['PM-STD']->id]);
        $skillsByCode['PK-GEO']->prerequisites()->syncWithoutDetaching([$skillsByCode['PM-BDR']->id]);
        $skillsByCode['PK-ALJ']->prerequisites()->syncWithoutDetaching([$skillsByCode['PM-PPT']->id]);

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicsByCode['PM']->id, 'title' => 'Ringkasan Konsep Mean, Median, dan Tepi Kelas'],
            [
                'skill_id' => $skillsByCode['PM-STD']->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Langkah inti membaca tabel distribusi frekuensi: identifikasi batas bawah, tepi bawah (batas bawah dikurangi 0,5), panjang kelas p, dan frekuensi kumulatif sebelum kelas median.',
                'sort_order' => 1,
            ]
        );

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicsByCode['PK']->id, 'title' => 'Strategi Cepat Jarak Titik ke Garis dan Bidang Kubus'],
            [
                'skill_id' => $skillsByCode['PK-GEO']->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Bentuk segitiga bantu terlebih dahulu untuk setiap soal jarak ruang. Pada kubus rusuk s, diagonal sisi bernilai s√2, diagonal ruang s√3, dan bidang BDG memotong EC pada rasio 1:2.',
                'sort_order' => 1,
            ]
        );

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicsByCode['PK']->id, 'title' => 'Pola Eliminasi Cepat dan Pemodelan Soal Cerita SPLTV'],
            [
                'skill_id' => $skillsByCode['PK-ALJ']->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Sebelum mengeliminasi penuh, cek apakah ketiga persamaan memiliki pola koefisien simetris yang bisa langsung dijumlahkan atau dikurangkan.',
                'sort_order' => 2,
            ]
        );

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicsByCode['PK']->id, 'title' => 'Ringkasan Operasi Penjumlahan dan Pengurangan Bilangan'],
            [
                'skill_id' => $skillsByCode['PK-BIL']->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Uraikan bilangan dua digit menjadi puluhan dan satuan agar penjumlahan atau pengurangan lebih cepat, lalu cek angka satuannya untuk verifikasi.',
                'sort_order' => 3,
            ]
        );

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicsByCode['PPU']->id, 'title' => 'Panduan Cepat Menentukan Sinonim Berdasarkan Konteks Kalimat'],
            [
                'skill_id' => $skillsByCode['PPU-SIN']->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Uji setiap pilihan sinonim dengan memasukkannya ke dalam kalimat sederhana; pilih kata yang tidak mengubah makna maupun kelas kata aslinya.',
                'sort_order' => 1,
            ]
        );

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicsByCode['PU']->id, 'title' => 'Panduan Silogisme, Modus Ponens, dan Modus Tollens'],
            [
                'skill_id' => $skillsByCode['PU-SML']->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Pastikan arah panah implikasi (P -> Q) tidak dibalik. Ingat ekuivalensi kontraposisi (~Q -> ~P) dan hukum penarikan simpulan berkuantor sebagian.',
                'sort_order' => 1,
            ]
        );

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicsByCode['PBM']->id, 'title' => 'Kaidah Kalimat Efektif dan EYD V untuk UTBK-SNBT'],
            [
                'skill_id' => $skillsByCode['PBM-KEF']->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Periksa kejelasan Subjek-Predikat di awal kalimat (hindari preposisi sebelum subjek), hilangkan pleonasme, dan jaga kesejajaran bentuk kata pada perincian.',
                'sort_order' => 1,
            ]
        );

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicsByCode['LBI']->id, 'title' => 'Strategi Menemukan Inti Bacaan dan Argumen Utama Teks'],
            [
                'skill_id' => $skillsByCode['LBI-MTU']->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Petakan kalimat pembuka dan penutup tiap paragraf, tandai bukti angka, lalu eliminasi opsi yang melebihi cakupan fakta teks.',
                'sort_order' => 1,
            ]
        );

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicsByCode['LBE']->id, 'title' => 'Context Clues and Academic Reading Strategies for UTBK'],
            [
                'skill_id' => $skillsByCode['LBE-MKK']->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Use contrast markers (however, whereas) and cause-effect cues inside the surrounding sentence to infer unfamiliar academic vocabulary accurately.',
                'sort_order' => 1,
            ]
        );

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicsByCode['PM']->id, 'title' => 'Strategi Cepat Perbandingan Senilai, Berbalik Nilai, dan Skala'],
            [
                'skill_id' => $skillsByCode['PM-PRB']->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Identifikasi terlebih dahulu apakah kedua besaran bergerak searah (senilai) atau berlawanan arah (berbalik nilai), lalu gunakan konversi 1 km = 100.000 cm untuk soal skala.',
                'sort_order' => 2,
            ]
        );

        $this->call(QuestionJsonSeeder::class);
    }
}
