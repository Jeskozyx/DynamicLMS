<?php

namespace App\Enums;

enum PracticeMode: string
{
    case SelfStudy = 'self_study';
    case MiniQuiz = 'mini_quiz';
    case Adaptive = 'adaptive';

    public function label(): string
    {
        return match ($this) {
            self::SelfStudy => 'Belajar Mandiri',
            self::MiniQuiz => 'Mini Quiz',
            self::Adaptive => 'Latihan Adaptif',
        };
    }
}
