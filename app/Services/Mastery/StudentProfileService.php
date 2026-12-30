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
     *     status: ?MasteryStatus,
     *     assessed_count: int,
     *     skill_count: int,
     *     playable_skill: ?Skill,
     *     x: float,
     *     y: float,
     *     label_x: float,
     *     label_y: float,
     *     outer_x: float,
     *     outer_y: float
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

        foreach ($topics as $index => $topic) {
            $topicSkills = $topic->skills;
            $allSkills = $allSkills->merge($topicSkills);

            $topicMasteries = $topicSkills
                ->map(static fn (Skill $skill) => $masteries->get($skill->id))
                ->filter();

            $score = $topicMasteries->isNotEmpty()
                ? (int) round((float) $topicMasteries->avg('score'))
                : null;

            $deltas = $topicMasteries
                ->map(static function ($mastery): ?float {
                    $meta = is_array($mastery->calculation_meta_json) ? $mastery->calculation_meta_json : [];

                    return isset($meta['score_delta']) ? (float) $meta['score_delta'] : null;
                })
                ->filter(static fn (?float $delta): bool => $delta !== null);

            $delta = $deltas->isNotEmpty() ? (int) round((float) $deltas->avg()) : 0;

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
                'status' => $score !== null ? MasteryStatus::fromScore((float) $score) : null,
                'assessed_count' => $topicMasteries->count(),
                'skill_count' => $topicSkills->count(),
                'playable_skill' => $playableSkill,
                'x' => $x,
                'y' => $y,
                'label_x' => $labelX,
                'label_y' => $labelY,
                'outer_x' => $outerX,
                'outer_y' => $outerY,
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
