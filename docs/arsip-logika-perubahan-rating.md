# Arsip Logika Perubahan Rating (Patch Delta v1 vs v2)

Dokumen ini menyimpan secara utuh kode logika perhitungan perubahan skor (`+ / -`) versi awal (**v1**) sebelum diganti ke logika berbasis sesi dan selisih nyata subtes (**v2**). Arsip ini disiapkan agar tim akademik atau pengembang dapat membandingkan kedua pendekatan maupun mengaktifkan kembali logika v1 bila dibutuhkan di masa depan.

## Perbandingan Singkat v1 vs v2

| Aspek | Logika v1 (Diarsipkan di dokumen ini) | Logika v2 (Aktif di aplikasi) |
|---|---|---|
| Perubahan per submateri (`skill`) | Membandingkan skor 1 butir soal sebelumnya vs skor saat ini (`previous_score` ditimpa tiap soal disubmit). | Membandingkan skor sebelum sesi terakhir dimulai (`session_previous_score`) vs skor saat ini. Submateri baru pada sesi pertama tampil **"Baru dikerjakan"**. |
| Perubahan per subtes (`PU..PM`) | Rata-rata dari `score_delta` seluruh submateri yang sudah dikerjakan dalam subtes tersebut. | Selisih nyata `skor subtes sekarang - skor subtes tepat sebelum sesi terakhir` pada subtes tersebut. |
| Perubahan `OVR` | Rata-rata dari `score_delta` seluruh submateri siswa. | Selisih nyata `OVR sekarang - OVR tepat sebelum sesi latihan terakhir siswa`. |
| Contoh kasus Bima (`LBI` 78 -> 67 setelah *Teks eksplanatif* 33%) | LBI tampil **`+7`** (tertarik riwayat kenaikan 3 submateri lama) dan *Teks eksplanatif* tampil **"Turun 4 poin"** (selisih soal ke-8 ke soal ke-9). | LBI tampil **`-11`** (turun dari 78 ke 67), OVR tampil **`-2`** (turun dari 63 ke 61), dan *Teks eksplanatif* tampil **"Baru dikerjakan"**. |

---

## Arsip Kode Asli Logika v1

### 1. `app/Services/Mastery/MasteryService.php` (v1: Per-Attempt Delta)

Pada versi v1, `previous_score` selalu mengambil nilai `StudentSkillMastery::score` tepat sebelum butir soal terakhir disimpan, sehingga setiap 1 jawaban baru langsung menimpa `previous_score` dan `score_delta`.

```php
public function recalculateForStudentSkill(User $student, Skill $skill): StudentSkillMastery
{
    $attempts = QuestionAttempt::query()
        ->where('student_id', $student->id)
        ->whereHas('question.skills', static function ($query) use ($skill): void {
            $query->where('skills.id', $skill->id);
        })
        ->orderBy('answered_at')
        ->get();

    $result = $this->calculator->calculate($attempts);
    $lastAttempt = $attempts->last();

    $existing = StudentSkillMastery::query()
        ->where('student_id', $student->id)
        ->where('skill_id', $skill->id)
        ->first();

    $previousScore = $existing !== null ? (float) $existing->score : null;
    $scoreDelta = $previousScore !== null ? round($result['score'] - $previousScore, 2) : null;

    $meta = array_merge($result['meta'], [
        'previous_score' => $previousScore,
        'score_delta' => $scoreDelta,
    ]);

    return StudentSkillMastery::query()->updateOrCreate(
        [
            'student_id' => $student->id,
            'skill_id' => $skill->id,
        ],
        [
            'score' => $result['score'],
            'status' => $result['status'],
            'total_attempts' => $result['total_attempts'],
            'last_assessed_at' => $lastAttempt?->answered_at,
            'calculation_meta_json' => $meta,
        ]
    );
}
```

### 2. `app/Services/Mastery/StudentProfileService.php` (v1: Rata-Rata Delta Submateri)

Pada versi v1, perubahan subtes (`$delta`) dan perubahan OVR (`$ovrDelta`) dihitung dari rata-rata `calculation_meta_json['score_delta']` milik seluruh submateri teruji, bukan selisih skor subtes sebelum sesi terakhir vs skor sekarang.

```php
// Perhitungan perubahan per subtes (di dalam loop foreach ($topics as $index => $topic)):
$deltas = $topicMasteries
    ->map(static function ($mastery): ?float {
        $meta = is_array($mastery->calculation_meta_json) ? $mastery->calculation_meta_json : [];

        return isset($meta['score_delta']) ? (float) $meta['score_delta'] : null;
    })
    ->filter(static fn (?float $delta): bool => $delta !== null)
    ->values();

$hasDelta = $deltas->isNotEmpty();
$delta = $hasDelta ? (int) round((float) $deltas->avg()) : 0;
```

```php
// Perhitungan perubahan per submateri (di dalam loop foreach ($topicSkills as $skill)):
$rawDelta = isset($meta['score_delta']) ? (float) $meta['score_delta'] : null;
$roundedDelta = $rawDelta !== null ? (int) round($rawDelta) : null;
```

```php
// Perhitungan perubahan Overall Rating ($ovrDelta):
$skillDeltas = $masteries
    ->map(static function ($mastery): ?float {
        $meta = is_array($mastery->calculation_meta_json) ? $mastery->calculation_meta_json : [];

        return isset($meta['score_delta']) ? (float) $meta['score_delta'] : null;
    })
    ->filter(static fn (?float $delta): bool => $delta !== null);

$ovrDelta = $skillDeltas->isNotEmpty() ? (int) round((float) $skillDeltas->avg()) : 0;
```

---

## Catatan Penggunaan Ulang

- Kunci `previous_score` dan `score_delta` tetap dipertahankan di `calculation_meta_json` pada logika v2 untuk kebutuhan umpan balik langsung per soal di halaman Latihan Adaptif (`AdaptivePracticePlayer`).
- Jika di kemudian hari ingin kembali ke tampilan v1 pada kartu profil, cukup arahkan kembali pembacaan `$delta`, `$roundedDelta`, dan `$ovrDelta` di `StudentProfileService::buildFor()` ke cuplikan v1 di atas.
