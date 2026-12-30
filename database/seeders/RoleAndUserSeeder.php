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

        // Dedicated 1-to-1 parent accounts so every student has an isolated Parent Portal view.
        $parentSpecs = [
            ['email' => 'ortu1@konstanta.test', 'name' => 'Ibu Sari Kusuma', 'child' => 'siswa1@konstanta.test', 'label' => 'Ibu Kandung'],
            ['email' => 'ortu@konstanta.test', 'name' => 'Bapak Hendra Mahendra', 'child' => 'siswa2@konstanta.test', 'label' => 'Orang Tua'],
            ['email' => 'ortu3@konstanta.test', 'name' => 'Bapak Agus Puspita', 'child' => 'siswa3@konstanta.test', 'label' => 'Ayah Kandung'],
            ['email' => 'ortu4@konstanta.test', 'name' => 'Ibu Ratna Saputra', 'child' => 'siswa4@konstanta.test', 'label' => 'Ibu Kandung'],
            ['email' => 'ortu5@konstanta.test', 'name' => 'Bapak Dedi Rahma', 'child' => 'siswa5@konstanta.test', 'label' => 'Ayah Kandung'],
        ];

        foreach ($parentSpecs as $spec) {
            $parent = User::query()->updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'role' => UserRole::Parent,
                    'password' => $password,
                ]
            );
            $parent->syncRoles([UserRole::Parent->value]);

            $parent->children()->sync([
                $studentsByEmail[$spec['child']]->id => ['relationship_label' => $spec['label']],
            ]);
        }
    }
}
