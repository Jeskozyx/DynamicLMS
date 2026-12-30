<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (UserRole::cases() as $roleCase) {
            Role::query()->firstOrCreate([
                'name' => $roleCase->value,
                'guard_name' => 'web',
            ]);
        }

        $password = Hash::make('password');

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@konstanta.test'],
            [
                'name' => 'Admin Akademik ELC',
                'role' => UserRole::Admin,
                'password' => $password,
            ]
        );
        $admin->syncRoles([UserRole::Admin->value]);

        $tutor = User::query()->updateOrCreate(
            ['email' => 'tutor@konstanta.test'],
            [
                'name' => 'Farid Pratama (Tutor Matematika)',
                'role' => UserRole::Tutor,
                'password' => $password,
            ]
        );
        $tutor->syncRoles([UserRole::Tutor->value]);

        $class12 = Classroom::query()->updateOrCreate(
            ['name' => '12 ELC A', 'academic_year' => '2026/2027'],
            ['level' => 12, 'is_active' => true]
        );
        $class11 = Classroom::query()->updateOrCreate(
            ['name' => '11 ELC A', 'academic_year' => '2026/2027'],
            ['level' => 11, 'is_active' => true]
        );
        $class10 = Classroom::query()->updateOrCreate(
            ['name' => '10 ELC A', 'academic_year' => '2026/2027'],
            ['level' => 10, 'is_active' => true]
        );

        $class12->members()->syncWithoutDetaching([$tutor->id => ['member_type' => 'tutor']]);
        $class11->members()->syncWithoutDetaching([$tutor->id => ['member_type' => 'tutor']]);
        $class10->members()->syncWithoutDetaching([$tutor->id => ['member_type' => 'tutor']]);

        $studentSpecs = [
            ['code' => 'ELC12-001', 'name' => 'Nadia Kusuma', 'email' => 'siswa1@konstanta.test'],
            ['code' => 'ELC12-002', 'name' => 'Bima Mahendra', 'email' => 'siswa2@konstanta.test'],
            ['code' => 'ELC12-003', 'name' => 'Rani Puspita', 'email' => 'siswa3@konstanta.test'],
            ['code' => 'ELC12-004', 'name' => 'Galih Saputra', 'email' => 'siswa4@konstanta.test'],
            ['code' => 'ELC12-005', 'name' => 'Aulia Rahma', 'email' => 'siswa5@konstanta.test'],
        ];

        $studentsByEmail = [];

        foreach ($studentSpecs as $spec) {
            $student = User::query()->updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'role' => UserRole::Student,
                    'student_code' => $spec['code'],
                    'password' => $password,
                ]
            );
            $student->syncRoles([UserRole::Student->value]);
            $class12->members()->syncWithoutDetaching([$student->id => ['member_type' => 'student']]);
            $studentsByEmail[$spec['email']] = $student;
        }

        $parent = User::query()->updateOrCreate(
            ['email' => 'ortu@konstanta.test'],
            [
                'name' => 'Bapak Hendra Mahendra',
                'role' => UserRole::Parent,
                'password' => $password,
            ]
        );
        $parent->syncRoles([UserRole::Parent->value]);

        // Link parent exclusively to Siswa 2 (Bima Mahendra) per roadmap Gelombang 0.3.
        $parent->children()->sync([
            $studentsByEmail['siswa2@konstanta.test']->id => ['relationship_label' => 'Orang Tua'],
        ]);
    }
}
