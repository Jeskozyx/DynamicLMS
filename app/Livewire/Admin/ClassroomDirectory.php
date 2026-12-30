<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use App\Services\Mastery\StudentProfileService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Kelas ELC & Relasi Akun')]
class ClassroomDirectory extends Component
{
    public string $search = '';

    public string $levelFilter = 'all';

    public ?int $inspectedStudentId = null;

    public function resetFilters(): void
    {
        $this->search = '';
        $this->levelFilter = 'all';
    }

    public function inspectStudentProfile(int $studentId): void
    {
        abort_unless(auth()->user()?->hasRole(UserRole::Admin->value), 403);
        User::role(UserRole::Student->value)->findOrFail($studentId);

        $this->inspectedStudentId = $studentId;
    }

    public function closeStudentProfile(): void
    {
        $this->inspectedStudentId = null;
    }

    public function render(StudentProfileService $profileService): View
    {
        $classrooms = Classroom::query()
            ->with(['tutors', 'students'])
            ->when($this->levelFilter !== 'all', function ($query): void {
                $query->where('level', (int) $this->levelFilter);
            })
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(static function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhereHas('students', static function ($studentQuery) use ($term): void {
                            $studentQuery->where('name', 'like', $term)
                                ->orWhere('student_code', 'like', $term);
                        });
                });
            })
            ->orderByDesc('level')
            ->orderBy('name')
            ->get();

        $parents = User::role(UserRole::Parent->value)
            ->with(['children.classrooms'])
            ->orderBy('name')
            ->get();

        $inspectedStudent = $this->inspectedStudentId
            ? User::query()->find($this->inspectedStudentId)
            : null;

        return view('livewire.admin.classroom-directory', [
            'classrooms' => $classrooms,
            'parents' => $parents,
            'inspectedProfile' => $inspectedStudent ? $profileService->buildFor($inspectedStudent) : null,
        ]);
    }
}
