<?php

namespace App\Support;

use App\Models\Question;
use App\Models\Skill;

class QuestionCodeGenerator
{
    /**
     * Generate the next sequential question code in format ELC-{MATERI}-{SUBMATERI}-{NNN}.
     */
    public static function forSkill(Skill $skill): string
    {
        $prefix = 'ELC-'.strtoupper($skill->code).'-';

        $existingCodes = Question::withTrashed()
            ->where('external_id', 'like', $prefix.'%')
            ->pluck('external_id');

        $maxSequence = 0;
        $prefixLength = strlen($prefix);

        foreach ($existingCodes as $code) {
            if (! is_string($code)) {
                continue;
            }

            $suffix = substr($code, $prefixLength);
            if (ctype_digit($suffix)) {
                $maxSequence = max($maxSequence, (int) $suffix);
            }
        }

        $sequence = $maxSequence + 1;
        do {
            $candidate = sprintf('%s%03d', $prefix, $sequence);
            $exists = Question::withTrashed()
                ->where('external_id', $candidate)
                ->exists();
            $sequence++;
        } while ($exists);

        return $candidate;
    }
}
