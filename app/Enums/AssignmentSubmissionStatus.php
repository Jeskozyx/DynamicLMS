<?php

namespace App\Enums;

enum AssignmentSubmissionStatus: string
{
    case NotSubmitted = 'not_submitted';
    case SubmittedOnTime = 'submitted_on_time';
    case SubmittedLate = 'submitted_late';
    case Graded = 'graded';

    public function label(): string
    {
        return match ($this) {
            self::NotSubmitted => 'Belum Dikumpulkan',
            self::SubmittedOnTime => 'Terkumpul Tepat Waktu',
            self::SubmittedLate => 'Terlambat',
            self::Graded => 'Sudah Dinilai',
        };
    }
}
