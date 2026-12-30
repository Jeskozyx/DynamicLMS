<?php

namespace App\Enums;

enum QuestionType: string
{
    case Mcq = 'mcq';
    case TrueFalseMatrix = 'true_false_matrix';

    public function label(): string
    {
        return match ($this) {
            self::Mcq => 'Pilihan Ganda',
            self::TrueFalseMatrix => 'Benar / Salah',
        };
    }
}
