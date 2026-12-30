<?php

namespace App\Services\Mastery;

use App\Enums\MasteryStatus;
use App\Models\Skill;
use App\Models\Topic;
use App\Models\User;

class StudentProfileService
{
    /**
     * Build the FIFA/PES-inspired Konstanta Pro Card & 7-subtest UTBK-SNBT radar dataset for a student.
     *
     * @return array{
     *   student: User,
     *   initials: string,
     *   classroom_label: string,
     *   ovr: ?int,
     *   ovr_delta: int,
     *   ovr_status: ?MasteryStatus,
     *   total_attempts: int,
     *   assessed_skills: int,
     *   mastered_skills: int,
     *   total_skills: int,
     *   axes: list<array{
     *     code: string,
     *     name: string,
     *     score: ?int,
     *     delta: int,
     *     has_delta: bool,
     *     status: ?MasteryStatus,
     *     assessed_count: int,
     *     untested_count: int,
     *     skill_count: int,
     *     correct_attempts: int,
     *     total_attempts: int,
     *     skills_breakdown: list<array{
     *       code: string,
     *       name: string,
     *       score: int,
     *       score_display: string,
     *       correct_attempts: int,
     *       total_attempts: int,
     *       previous_score: ?string,
     *       delta: ?int,
     *       delta_display: ?string,
     *       status: MasteryStatus
     *     }>,
     *     formula_text: string,
     *     delta_text: string,
     *     playable_skill: ?Skill,
     *     x: float,
     *     y: float,
     *     label_x: float,
     *     label_y: float,
     *     outer_x: float,
     *     outer_y: float,
     *     x_pct: float,
     *     y_pct: float,
     *     label_x_pct: float,
     *     label_y_pct: float
     *   }>,
     *   radar_rings: list<array{level: int, points: string, is_target: bool}>,
     *   data_polygon_points: string,
     *   has_radar_data: bool,
     *   weakest_axis: ?array<string, mixed>,
     *   strongest_axes: list<array<string, mixed>>,
     *   focus_skill: ?Skill,
     *   mastered_threshold: int,
     *   sync_enabled: bool
     * }
     */
    public function buildFor(User $student): array
    {
        $student->loadMissing(['classrooms', 'skillMasteries']);

        $topics = Topic::query()
            ->with([
                'skills' => static fn ($query) => $query
                    ->withCount(['questions' => static fn ($qq) => $qq->where('is_active', true)])
                    ->orderBy('sort_order'),
            ])
            ->orderBy('sort_order')
            ->get();

        $masteries = $student->skillMasteries->keyBy('skill_id');
        $masteredThreshold = (int) config('lms.mastery.mastered_min_score', 75);

        $size = 276.0;
        $cx = $size / 2;
        $cy = $size / 2;
        $maxR = $size * 0.34;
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

        $formatId = static function (float $value): string {
            $rounded = round($value, 1);
            if (abs($rounded - round($rounded)) < 0.05) {
                return (string) (int) round($rounded);
            }

            return number_format($rounded, 1, ',', '.');
        };

        $formatSigned = static function (float $value) use ($formatId): string {
            $rounded = round($value, 1);
            if (abs($rounded) < 0.05) {
                return '0';
            }

            return ($rounded > 0 ? '+' : '-').$formatId(abs($rounded));
        };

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
            $scoreTerms = [];

            foreach ($topicSkills as $skill) {
                $mastery = $masteries->get($skill->id);
                if ($mastery === null) {
                    continue;
                }

                $meta = is_array($mastery->calculation_meta_json) ? $mastery->calculation_meta_json : [];
                $correctAttempts = (int) ($meta['correct_attempts'] ?? 0);
                $totalAttempts = (int) $mastery->total_attempts;
                $rawScore = (float) $mastery->score;
                $rawPrev = isset($meta['previous_score']) ? (float) $meta['previous_score'] : null;
                $rawDelta = isset($meta['score_delta']) ? (float) $meta['score_delta'] : null;

                $topicCorrect += $correctAttempts;
                $topicAttempts += $totalAttempts;
                $scoreTerms[] = $formatId($rawScore);

                $skillsBreakdown[] = [
                    'code' => $skill->code,
                    'name' => $skill->name,
                    'score' => (int) round($rawScore),
                    'score_display' => $formatId($rawScore),
                    'correct_attempts' => $correctAttempts,
                    'total_attempts' => $totalAttempts,
                    'previous_score' => $rawPrev !== null ? $formatId($rawPrev) : null,
                    'delta' => $rawDelta !== null ? (int) round($rawDelta) : null,
                    'delta_display' => $rawDelta !== null ? $formatSigned($rawDelta) : null,
                    'status' => $mastery->status,
                ];
            }

            $assessedCount = count($skillsBreakdown);
            $skillCount = $topicSkills->count();
            $untestedCount = $skillCount - $assessedCount;

            if ($assessedCount === 0) {
                $formulaText = "Belum ada submateri yang diuji (0/{$skillCount}). Submateri yang belum diuji tidak dihitung sebagai nilai 0.";
                $deltaText = 'Kerjakan latihan adaptif pada salah satu submateri untuk membentuk skor dan delta subtes ini.';
            } elseif ($assessedCount === 1) {
                $single = $skillsBreakdown[0];
                $formulaText = "Berasal dari 1/{$skillCount} submateri diuji: {$single['code']} = {$single['score_display']}% → {$score}.";
                $deltaText = $hasDelta
                    ? 'Delta '.($delta > 0 ? '+'.$delta : (string) $delta).' berasal dari selisih skor pembaruan terakhir pada '.$single['code'].'.'
                    : 'Delta belum tersedia (muncul setelah ada pembaruan skor berikutnya).';
            } else {
                $formulaText = "Rata-rata {$assessedCount}/{$skillCount} submateri diuji: (".implode(' + ', $scoreTerms).") / {$assessedCount} = ".$formatId($avgRaw ?? 0)." → {$score}.";
                if ($hasDelta) {
                    $deltaTerms = $deltas->map(static fn (float $val): string => $formatSigned($val))->implode(', ');
                    $signedAvg = $delta > 0 ? '+'.$delta : (string) $delta;
                    $deltaText = "Delta {$signedAvg} = rerata perubahan {$deltas->count()} submateri ({$deltaTerms}).";
                } else {
                    $deltaText = 'Delta belum tersedia (muncul setelah ada pembaruan skor berikutnya).';
                }
            }

            [$x, $y] = $pointAt($index, (float) ($score ?? 0));
            [$outerX, $outerY] = $pointAt($index, 100.0);
            [$labelX, $labelY] = $pointAt($index, 124.0);

            $playableSkill = $topicSkills
                ->filter(static fn (Skill $skill): bool => (int) $skill->questions_count > 0)
                ->sortBy(static function (Skill $skill) use ($masteries): float {
                    $m = $masteries->get($skill->id);

                    return $m ? (float) $m->score : -1.0;
                })
                ->first();

            $axes[] = [
                'code' => $topic->code,
                'name' => $topic->name,
                'score' => $score,
                'delta' => $delta,
                'has_delta' => $hasDelta,
                'status' => $score !== null ? MasteryStatus::fromScore((float) $score) : null,
                'assessed_count' => $assessedCount,
                'untested_count' => $untestedCount,
                'skill_count' => $skillCount,
                'correct_attempts' => $topicCorrect,
                'total_attempts' => $topicAttempts,
                'skills_breakdown' => $skillsBreakdown,
                'formula_text' => $formulaText,
                'delta_text' => $deltaText,
                'playable_skill' => $playableSkill,
                'x' => $x,
                'y' => $y,
                'label_x' => $labelX,
                'label_y' => $labelY,
                'outer_x' => $outerX,
                'outer_y' => $outerY,
                'x_pct' => round(($x / $size) * 100, 2),
                'y_pct' => round(($y / $size) * 100, 2),
                'label_x_pct' => round(($labelX / $size) * 100, 2),
                'label_y_pct' => round(($labelY / $size) * 100, 2),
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
            'radar_rings' => $radarRings,
            'data_polygon_points' => $dataPolygonPoints,
            'has_radar_data' => $scoredAxes !== [],
            'weakest_axis' => $weakestAxis,
            'strongest_axes' => $strongestAxes,
            'focus_skill' => $focusSkill,
            'mastered_threshold' => $masteredThreshold,
            'sync_enabled' => (bool) config('lms.adaptive.sync_start_level_from_profile', false),
        ];
    }
}
