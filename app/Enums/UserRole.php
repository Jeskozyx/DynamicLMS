<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Tutor = 'tutor';
    case Student = 'student';
    case Parent = 'parent';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Tutor => 'Tutor',
            self::Student => 'Siswa',
            self::Parent => 'Orang Tua',
        };
    }

    public function portalTitle(): string
    {
        return match ($this) {
            self::Admin => 'Admin ELC',
            self::Tutor => 'Portal Tutor',
            self::Student => 'Portal Siswa',
            self::Parent => 'Portal Orang Tua',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Tutor => 'tutor.dashboard',
            self::Student => 'student.dashboard',
            self::Parent => 'parent.dashboard',
        };
    }
}
