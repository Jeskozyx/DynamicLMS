<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Kelas ELC & Relasi Akun')]
class ClassroomDirectory extends Component
{
    public string $search = '';

    public string $levelFilter = 'all';

    public function resetFilters(): void
    {
        $this->search = '';
        $this->levelFilter = 'all';
    }

    public function render(): View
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

        $parents = User::query()
            ->where('role', UserRole::Parent->value)
            ->with(['children.classrooms'])
            ->orderBy('name')
            ->get();

        return view('livewire.admin.classroom-directory', [
            'classrooms' => $classrooms,
            'parents' => $parents,
        ]);
    }
}
