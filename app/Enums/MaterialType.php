<?php

namespace App\Enums;

enum MaterialType: string
{
    case Article = 'article';
    case Pdf = 'pdf';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::Article => 'Ringkasan Teks',
            self::Pdf => 'Dokumen PDF',
            self::Video => 'Video Penjelasan',
        };
    }
}
