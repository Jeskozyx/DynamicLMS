<?php

namespace App\Services\Mastery;

use App\Enums\MasteryStatus;
use App\Models\PracticeSession;
use App\Models\Skill;
use App\Models\Topic;
use App\Models\User;

class StudentProfileService
{
    /**
     * Build the FIFA/PES-inspired Konstanta Pro Card & 7-subtest UTBK-SNBT radar dataset for a student.
     *
     * @return array<string, mixed>
     */
    public function buildFor(User $student): array
    {
        $student->loadMissing(['classrooms', 'skillMasteries']);

        $topics = Topic::query()
            ->with([
                'subject',
                'skills' => static fn ($query) => $query
                    ->withCount(['questions' => static fn ($qq) => $qq->where('is_active', true)])
                    ->orderBy('sort_order'),
            ])
            ->orderBy('sort_order')
            ->get();

        $masteries = $student->skillMasteries->keyBy('skill_id');
        $masteredThreshold = (int) config('lms.mastery.mastered_min_score', 75);

        $size = 360.0;
        $cx = $size / 2;
        $cy = $size / 2;
        $maxR = $size * 0.365;
        $axisCount = max(1, $topics->count());

        $pointAt = static function (int $index, float $percent) use ($cx, $cy, $maxR, $axisCount): array {
            $angle = (-M_PI / 2) + ($index * 2 * M_PI / $axisCount);
            $r = ($percent / 100.0) * $maxR;

            return [
                round($cx + $r * cos($angle), 1),
                round($cy + $r * sin($angle), 1),
            ];
        };

        $axes = [];
        $allSkills = collect();

        foreach ($topics as $index => $topic) {
            $topicSkills = $topic->skills;
            $allSkills = $allSkills->merge($topicSkills);

            $topicMasteries = $topicSkills
                ->map(static fn (Skill $skill) => $masteries->get($skill->id))
                ->filter();

            $avgRaw = $topicMasteries->isNotEmpty() ? (float) $topicMasteries->avg('score') : null;
            $score = $avgRaw !== null ? (int) round($avgRaw) : null;

            $deltas = $topicMasteries
                ->map(static function ($mastery): ?float {
                    $meta = is_array($mastery->calculation_meta_json) ? $mastery->calculation_meta_json : [];

                    return isset($meta['score_delta']) ? (float) $meta['score_delta'] : null;
                })
                ->filter(static fn (?float $delta): bool => $delta !== null)
                ->values();

            $hasDelta = $deltas->isNotEmpty();
            $delta = $hasDelta ? (int) round((float) $deltas->avg()) : 0;

            $skillsBreakdown = [];
            $topicCorrect = 0;
            $topicAttempts = 0;

            foreach ($topicSkills as $skill) {
                $mastery = $masteries->get($skill->id);
                if ($mastery === null) {
                    continue;
                }

                $meta = is_array($mastery->calculation_meta_json) ? $mastery->calculation_meta_json : [];
                $correctAttempts = (int) ($meta['correct_attempts'] ?? 0);
                $totalAttempts = (int) $mastery->total_attempts;
                $rawScore = (float) $mastery->score;
                $rawDelta = isset($meta['score_delta']) ? (float) $meta['score_delta'] : null;
                $roundedDelta = $rawDelta !== null ? (int) round($rawDelta) : null;

                $topicCorrect += $correctAttempts;
                $topicAttempts += $totalAttempts;

                if ($roundedDelta === null) {
                    $subChangeLabel = 'Baru dikerjakan';
                    $subChangeDirection = 'new';
                } elseif ($roundedDelta > 0) {
                    $subChangeLabel = 'Naik '.$roundedDelta.' poin';
                    $subChangeDirection = 'up';
                } elseif ($roundedDelta < 0) {
                    $subChangeLabel = 'Turun '.abs($roundedDelta).' poin';
                    $subChangeDirection = 'down';
                } else {
                    $subChangeLabel = 'Tetap';
                    $subChangeDirection = 'flat';
                }

                $skillsBreakdown[] = [
                    'code' => $skill->code,
                    'name' => $skill->name,
                    'score' => (int) round($rawScore),
                    'correct_attempts' => $correctAttempts,
                    'total_attempts' => $totalAttempts,
                    'delta' => $roundedDelta,
                    'change_label' => $subChangeLabel,
                    'change_direction' => $subChangeDirection,
                    'status_key' => $mastery->status->value,
                    'status_label' => $mastery->status->label(),
                ];
            }

            $assessedCount = count($skillsBreakdown);
            $skillCount = $topicSkills->count();
            $untestedCount = $skillCount - $assessedCount;

            if ($assessedCount === 0) {
                $summaryText = "Belum ada submateri yang dikerjakan (0 dari {$skillCount}).";
                $changeLabel = null;
                $changeDirection = 'new';
                $changeDetail = 'Mulai latihan pada salah satu submateri untuk melihat perkembangan nilaimu.';
            } else {
                $summaryText = $assessedCount === 1
                    ? "Berasal dari 1 submateri yang sudah dikerjakan (dari {$skillCount} submateri)."
                    : "Rata-rata dari {$assessedCount} submateri yang sudah dikerjakan (dari {$skillCount} submateri).";

                if (! $hasDelta) {
                    $changeLabel = 'Baru mulai';
                    $changeDirection = 'new';
                    $changeDetail = 'Perubahan nilai akan muncul setelah kamu mengerjakan latihan berikutnya.';
                } elseif ($delta > 0) {
                    $changeLabel = 'Naik '.$delta.' poin';
                    $changeDirection = 'up';
                    $changeDetail = "Naik {$delta} poin dibanding latihan sebelumnya.";
                } elseif ($delta < 0) {
                    $changeLabel = 'Turun '.abs($delta).' poin';
                    $changeDirection = 'down';
                    $changeDetail = 'Turun '.abs($delta).' poin dibanding latihan sebelumnya.';
                } else {
                    $changeLabel = 'Tetap';
                    $changeDirection = 'flat';
                    $changeDetail = 'Nilaimu masih sama dibanding latihan sebelumnya.';
                }
            }

            $untestedNote = $untestedCount > 0
                ? "{$untestedCount} submateri lainnya belum dikerjakan dan tidak mengurangi nilai."
                : 'Seluruh submateri pada bagian ini sudah pernah dikerjakan.';

            [$x, $y] = $pointAt($index, (float) ($score ?? 0));
            [$outerX, $outerY] = $pointAt($index, 100.0);
            [$labelX, $labelY] = $pointAt($index, 119.5);

            // Pick quadrant-aware placement so the floating hover panel sits cleanly beside each axis without clipping.
            if ($labelY < $size * 0.20) {
                $tooltipPlacement = 'top';
            } elseif ($labelX > $cx + 10.0) {
                $tooltipPlacement = $labelY > $size * 0.76 ? 'bottom-right' : 'right';
            } else {
                $tooltipPlacement = $labelY > $size * 0.76 ? 'bottom-left' : 'left';
            }

            $playableSkill = $topicSkills
                ->filter(static fn (Skill $skill): bool => (int) $skill->questions_count > 0)
                ->sortBy(static function (Skill $skill) use ($masteries): float {
                    $m = $masteries->get($skill->id);

                    return $m ? (float) $m->score : -1.0;
                })
                ->first();

            $statusObj = $score !== null ? MasteryStatus::fromScore((float) $score) : null;

            $axes[] = [
                'index' => $index,
                'code' => $topic->code,
                'name' => $topic->name,
                'group_code' => $topic->subject?->code ?? 'TPS',
                'group_name' => $topic->subject?->name ?? 'Tes Potensi Skolastik',
                'score' => $score,
                'delta' => $delta,
                'has_delta' => $hasDelta,
                'status' => $statusObj,
                'status_key' => $statusObj ? $statusObj->value : 'untested',
                'status_label' => $statusObj ? $statusObj->label() : 'Belum Diuji',
                'assessed_count' => $assessedCount,
                'untested_count' => $untestedCount,
                'skill_count' => $skillCount,
                'correct_attempts' => $topicCorrect,
                'total_attempts' => $topicAttempts,
                'skills_breakdown' => $skillsBreakdown,
                'summary_text' => $summaryText,
                'change_label' => $changeLabel,
                'change_direction' => $changeDirection,
                'change_detail' => $changeDetail,
                'untested_note' => $untestedNote,
                'tooltip_placement' => $tooltipPlacement,
                'playable_skill' => $playableSkill,
                'x' => $x,
                'y' => $y,
                'label_x' => $labelX,
                'label_y' => $labelY,
                'outer_x' => $outerX,
                'outer_y' => $outerY,
                'label_x_pct' => round(($labelX / $size) * 100, 2),
                // Visual midpoint of the two SVG label lines (code at label_y - 3, score at label_y + 13)
                'label_y_pct' => round((($labelY + 1.0) / $size) * 100, 2),
            ];
        }

        $scoredAxes = array_values(array_filter($axes, static fn (array $axis): bool => $axis['score'] !== null));
        $ovr = $scoredAxes !== []
            ? (int) round(array_sum(array_column($scoredAxes, 'score')) / count($scoredAxes))
            : null;

        $skillDeltas = $masteries
            ->map(static function ($mastery): ?float {
                $meta = is_array($mastery->calculation_meta_json) ? $mastery->calculation_meta_json : [];

                return isset($meta['score_delta']) ? (float) $meta['score_delta'] : null;
            })
            ->filter(static fn (?float $delta): bool => $delta !== null);

        $ovrDelta = $skillDeltas->isNotEmpty() ? (int) round((float) $skillDeltas->avg()) : 0;

        $radarRings = [];
        foreach ([25, 50, $masteredThreshold, 100] as $ringLevel) {
            $ringPts = [];
            for ($i = 0; $i < $axisCount; $i++) {
                [$rx, $ry] = $pointAt($i, (float) $ringLevel);
                $ringPts[] = "{$rx},{$ry}";
            }
            $radarRings[] = [
                'level' => $ringLevel,
                'points' => implode(' ', $ringPts),
                'is_target' => $ringLevel === $masteredThreshold,
            ];
        }

        $dataPolygonPoints = implode(' ', array_map(
            static fn (array $axis): string => "{$axis['x']},{$axis['y']}",
            $axes
        ));

        usort($scoredAxes, static fn (array $a, array $b): int => ($a['score'] ?? 0) <=> ($b['score'] ?? 0));
        $weakestAxis = $scoredAxes[0] ?? null;
        $strongestAxes = array_slice(array_reverse($scoredAxes), 0, 2);

        $tpsScored = array_values(array_filter(
            $axes,
            static fn (array $axis): bool => $axis['group_code'] === 'TPS' && $axis['score'] !== null
        ));
        $litScored = array_values(array_filter(
            $axes,
            static fn (array $axis): bool => $axis['group_code'] !== 'TPS' && $axis['score'] !== null
        ));

        $tpsAvg = $tpsScored !== []
            ? (int) round(array_sum(array_column($tpsScored, 'score')) / count($tpsScored))
            : null;
        $litAvg = $litScored !== []
            ? (int) round(array_sum(array_column($litScored, 'score')) / count($litScored))
            : null;

        $tuntasAxesCount = count(array_filter(
            $scoredAxes,
            static fn (array $axis): bool => $axis['score'] >= $masteredThreshold
        ));
        $berkembangAxesCount = count(array_filter(
            $scoredAxes,
            static fn (array $axis): bool => $axis['score'] >= 55 && $axis['score'] < $masteredThreshold
        ));
        $remedialAxesCount = count(array_filter(
            $scoredAxes,
            static fn (array $axis): bool => $axis['score'] < 55
        ));

        $recentSessions = PracticeSession::query()
            ->where('student_id', $student->id)
            ->whereHas('attempts')
            ->with(['attempts:id,session_id,is_correct', 'skill:id,name'])
            ->latest('started_at')
            ->latest('id')
            ->limit(5)
            ->get()
            ->reverse()
            ->values();

        $trendRaw = $recentSessions->map(static function (PracticeSession $session, int $i): array {
            $total = $session->attempts->count();
            $correct = $session->attempts->where('is_correct', true)->count();

            return [
                'label' => ($session->finished_at ?? $session->started_at)?->format('d M') ?? 'Sesi '.($i + 1),
                'skill_name' => $session->skill?->name ?? 'Latihan Adaptif',
                'accuracy' => $total > 0 ? (int) round(($correct / $total) * 100) : 0,
            ];
        })->all();

        $trendPoints = [];
        $trendCount = count($trendRaw);
        if ($trendCount >= 2) {
            $scoresOnly = array_column($trendRaw, 'accuracy');
            $minVal = max(0, min($scoresOnly) - 10);
            $maxVal = min(100, max($scoresOnly) + 10);
            $span = max(10, $maxVal - $minVal);
            $w = 220.0;
            $h = 52.0;
            $pad = 10.0;

            foreach ($trendRaw as $i => $item) {
                $px = round($pad + ($i * ($w - $pad * 2) / ($trendCount - 1)), 1);
                $py = round($h - $pad - ((($item['accuracy'] - $minVal) / $span) * ($h - $pad * 2)), 1);
                $trendPoints[] = array_merge($item, ['x' => $px, 'y' => $py]);
            }
        }

        $trendPolyline = implode(' ', array_map(
            static fn (array $pt): string => "{$pt['x']},{$pt['y']}",
            $trendPoints
        ));
        $trendStart = $trendPoints !== [] ? $trendPoints[0]['accuracy'] : null;
        $trendEnd = $trendPoints !== [] ? $trendPoints[count($trendPoints) - 1]['accuracy'] : null;

        $enablePes = (bool) config('lms.profile_card.enable_pes_card', true);
        $enableFm = (bool) config('lms.profile_card.enable_fm_card', true);
        if (! $enablePes && ! $enableFm) {
            $enableFm = true;
        }
        $defaultMode = (string) config('lms.profile_card.default_mode', 'fm_scout');
        if ($defaultMode === 'pes_modern' && ! $enablePes) {
            $defaultMode = 'fm_scout';
        } elseif ($defaultMode === 'fm_scout' && ! $enableFm) {
            $defaultMode = 'pes_modern';
        } elseif (! in_array($defaultMode, ['pes_modern', 'fm_scout'], true)) {
            $defaultMode = $enableFm ? 'fm_scout' : 'pes_modern';
        }

        $initialFocusAxisIndex = $weakestAxis !== null ? (int) $weakestAxis['index'] : 0;

        $playableSkills = $allSkills->filter(static fn (Skill $skill): bool => (int) $skill->questions_count > 0);
        $focusSkill = ($playableSkills->isNotEmpty() ? $playableSkills : $allSkills)
            ->sortBy(static function (Skill $skill) use ($masteries): float {
                $m = $masteries->get($skill->id);

                return $m ? (float) $m->score : -1.0;
            })
            ->first();

        $initials = collect(explode(' ', trim($student->name)))
            ->filter()
            ->take(2)
            ->map(static fn (string $part): string => strtoupper(substr($part, 0, 1)))
            ->implode('') ?: 'EL';

        return [
            'student' => $student,
            'initials' => $initials,
            'classroom_label' => $student->classrooms->pluck('name')->join(', ') ?: 'Siswa ELC',
            'ovr' => $ovr,
            'ovr_delta' => $ovrDelta,
            'ovr_status' => $ovr !== null ? MasteryStatus::fromScore((float) $ovr) : null,
            'total_attempts' => (int) $masteries->sum('total_attempts'),
            'assessed_skills' => $masteries->count(),
            'mastered_skills' => $masteries->where('status', MasteryStatus::Mastered)->count(),
            'total_skills' => $allSkills->count(),
            'axes' => $axes,
            'tps_avg' => $tpsAvg,
            'lit_avg' => $litAvg,
            'tuntas_axes_count' => $tuntasAxesCount,
            'berkembang_axes_count' => $berkembangAxesCount,
            'remedial_axes_count' => $remedialAxesCount,
            'trend_points' => $trendPoints,
            'trend_polyline' => $trendPolyline,
            'trend_start' => $trendStart,
            'trend_end' => $trendEnd,
            'trend_is_up' => $trendStart !== null && $trendEnd !== null ? $trendEnd >= $trendStart : true,
            'radar_rings' => $radarRings,
            'data_polygon_points' => $dataPolygonPoints,
            'has_radar_data' => $scoredAxes !== [],
            'weakest_axis' => $weakestAxis,
            'strongest_axes' => $strongestAxes,
            'initial_focus_axis_index' => $initialFocusAxisIndex,
            'focus_skill' => $focusSkill,
            'mastered_threshold' => $masteredThreshold,
            'sync_enabled' => (bool) config('lms.adaptive.sync_start_level_from_profile', false),
            'card_modes' => [
                'enable_pes' => $enablePes,
                'enable_fm' => $enableFm,
                'default_mode' => $defaultMode,
                'can_switch' => $enablePes && $enableFm,
            ],
        ];
    }
}
