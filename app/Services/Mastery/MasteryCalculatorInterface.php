<?php

namespace App\Services\Mastery;

use App\Enums\MasteryStatus;
use App\Models\QuestionAttempt;
use Illuminate\Support\Collection;

interface MasteryCalculatorInterface
{
    /**
     * @param  Collection<int, QuestionAttempt>  $attempts
     * @return array{score: float, status: MasteryStatus, total_attempts: int, meta: array<string, mixed>}
     */
    public function calculate(Collection $attempts): array;
}
