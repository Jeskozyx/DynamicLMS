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
     * Seed only accounts, classrooms, curriculum/Q-Matrix, starter materials, and the 45-question bank,
     * leaving all practice attempts, mastery scores, remedials, and assignments completely empty.
     */
    public function run(): void
    {
        $this->call(RoleAndUserSeeder::class);

        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();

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

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicStat->id, 'title' => 'Ringkasan Konsep Mean, Median, dan Tepi Kelas'],
            [
                'skill_id' => $skillStat01->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Langkah inti membaca tabel distribusi frekuensi: identifikasi batas bawah, tepi bawah (batas bawah dikurangi 0,5), panjang kelas p, dan frekuensi kumulatif sebelum kelas median.',
                'sort_order' => 1,
            ]
        );

        LearningMaterial::query()->updateOrCreate(
            ['topic_id' => $topicBrsd->id, 'title' => 'Strategi Cepat Jarak Titik ke Garis dan Bidang Kubus'],
            [
                'skill_id' => $skillBrsd02->id,
                'created_by' => $tutor->id,
                'type' => MaterialType::Article,
                'content' => 'Bentuk segitiga bantu terlebih dahulu untuk setiap soal jarak ruang. Pada kubus rusuk s, diagonal sisi bernilai s√2, diagonal ruang s√3, dan bidang BDG memotong EC pada rasio 1:2.',
                'sort_order' => 1,
            ]
        );

        LearningMaterial::query()->updateOrCreate(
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
    }
}
