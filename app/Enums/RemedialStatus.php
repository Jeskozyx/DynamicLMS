<?php

namespace App\Enums;

enum RemedialStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Adjusted = 'adjusted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Keputusan',
            self::Approved => 'Disetujui Tutor',
            self::Adjusted => 'Disesuaikan Tutor',
            self::Rejected => 'Ditunda / Ditolak',
        };
    }
}
