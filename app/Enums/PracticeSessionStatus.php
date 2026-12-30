<?php

namespace App\Enums;

enum PracticeSessionStatus: string
{
    case InProgress = 'in_progress';
    case Mastered = 'mastered';
    case NeedsRemedial = 'needs_remedial';
    case Completed = 'completed';
}
