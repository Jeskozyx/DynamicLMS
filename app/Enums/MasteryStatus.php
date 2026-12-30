<?php

namespace App\Enums;

enum MasteryStatus: string
{
    case Mastered = 'mastered';
    case Developing = 'developing';
    case NeedsAttention = 'needs_attention';

    public static function fromScore(float $score): self
    {
        $masteredMin = (float) config('lms.mastery.mastered_min_score', 75);
        $developingMin = (float) config('lms.mastery.developing_min_score', 50);

        if ($score >= $masteredMin) {
            return self::Mastered;
        }

        if ($score >= $developingMin) {
            return self::Developing;
        }

        return self::NeedsAttention;
    }

    public function label(): string
    {
        return match ($this) {
            self::Mastered => 'Sudah Dikuasai',
            self::Developing => 'Sedang Berkembang',
            self::NeedsAttention => 'Perlu Perhatian',
        };
    }

    public function parentGuidance(): string
    {
        return match ($this) {
            self::Mastered => 'Anak sudah menguasai topik ini dengan baik dan cukup menjaga latihan berkala.',
            self::Developing => 'Kemampuan terus berkembang; disarankan melanjutkan latihan mandiri secara bertahap.',
            self::NeedsAttention => 'Topik ini perlu pendampingan tambahan dan peninjauan ulang konsep dasar.',
        };
    }
}
