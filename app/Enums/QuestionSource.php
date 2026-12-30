<?php

namespace App\Enums;

enum QuestionSource: string
{
    case Local = 'local';
    case DummyJson = 'dummy_json';
    case ApiPusat = 'api_pusat';
    case Vendor = 'vendor';

    public function label(): string
    {
        return match ($this) {
            self::Local => 'Lokal',
            self::DummyJson => 'Impor JSON',
            self::ApiPusat => 'API Pusat',
            self::Vendor => 'Vendor',
        };
    }

    public function isReadOnly(): bool
    {
        return in_array($this, [self::ApiPusat, self::Vendor], true);
    }
}
