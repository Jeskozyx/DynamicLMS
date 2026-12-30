<?php

namespace App\Services\Mastery;

use App\Enums\MasteryStatus;
use Illuminate\Support\Collection;

class SimpleAccuracyCalculator implements MasteryCalculatorInterface
{
    public function calculate(Collection $attempts): array
    {
        $total = $attempts->count();

        if ($total === 0) {
            return [
                'score' => 0.0,
                'status' => MasteryStatus::NeedsAttention,
                'total_attempts' => 0,
                'meta' => [
                    'calculator' => 'simple_accuracy_v2',
                    'correct_attempts' => 0,
                ],
            ];
        }

        $correct = $attempts->where('is_correct', true)->count();
        $score = round(($correct / $total) * 100, 2);

        return [
            'score' => $score,
            'status' => MasteryStatus::fromScore($score),
            'total_attempts' => $total,
            'meta' => [
                'calculator' => 'simple_accuracy_v2',
                'correct_attempts' => $correct,
            ],
        ];
    }
}
