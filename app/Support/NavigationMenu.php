<?php

namespace App\Support;

use App\Enums\UserRole;

class NavigationMenu
{
    /**
     * @return list<array{group: string, items: list<array{label: string, route: string, icon: string}>}>
     */
    public static function forRole(UserRole $role): array
    {
        return match ($role) {
            UserRole::Student => [
                [
                    'group' => 'Belajar',
                    'items' => [
                        ['label' => 'Beranda & Skill Map', 'route' => 'student.dashboard', 'icon' => 'target'],
                        ['label' => 'Katalog Bank Soal', 'route' => 'student.catalog', 'icon' => 'book-open'],
                    ],
                ],
                [
                    'group' => 'Evaluasi',
                    'items' => [
                        ['label' => 'Rapor & Analisis Butir', 'route' => 'student.reports', 'icon' => 'file-text'],
                    ],
                ],
            ],
            UserRole::Tutor => [
                [
                    'group' => 'Intervensi',
                    'items' => [
                        ['label' => 'Antrean Remedial', 'route' => 'tutor.dashboard', 'icon' => 'clipboard-list'],
                        ['label' => 'Pantauan Kelas ELC', 'route' => 'tutor.classes', 'icon' => 'users'],
                    ],
                ],
                [
                    'group' => 'Kurikulum',
                    'items' => [
                        ['label' => 'Bank Soal & Q-Matrix', 'route' => 'tutor.questions', 'icon' => 'layers'],
                        ['label' => 'Buat Soal Baru', 'route' => 'tutor.questions.create', 'icon' => 'plus'],
                    ],
                ],
            ],
            UserRole::Admin => [
                [
                    'group' => 'Operasional',
                    'items' => [
                        ['label' => 'Ringkasan ELC', 'route' => 'admin.dashboard', 'icon' => 'home'],
                        ['label' => 'Kelas & Relasi Akun', 'route' => 'admin.classrooms', 'icon' => 'users'],
                    ],
                ],
                [
                    'group' => 'Master Data',
                    'items' => [
                        ['label' => 'Struktur Skill Map', 'route' => 'admin.skill-map', 'icon' => 'layers'],
                    ],
                ],
            ],
            UserRole::Parent => [
                [
                    'group' => 'Pantauan',
                    'items' => [
                        ['label' => 'Ringkasan Progres Anak', 'route' => 'parent.dashboard', 'icon' => 'graduation-cap'],
                    ],
                ],
            ],
        };
    }
}
