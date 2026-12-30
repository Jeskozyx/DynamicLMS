<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\Question;
use App\Models\Skill;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Ringkasan Operasional ELC')]
class SystemOverview extends Component
{
    public function render(): View
    {
        $roleCounts = [
            'admin' => User::query()->where('role', UserRole::Admin->value)->count(),
            'tutor' => User::query()->where('role', UserRole::Tutor->value)->count(),
            'student' => User::query()->where('role', UserRole::Student->value)->count(),
            'parent' => User::query()->where('role', UserRole::Parent->value)->count(),
        ];

        $questionSources = Question::query()
            ->select('source', DB::raw('COUNT(*) as total'), DB::raw('MAX(synced_at) as last_synced_at'))
            ->groupBy('source')
            ->get();

        $classrooms = Classroom::query()
            ->withCount(['students', 'tutors'])
            ->orderByDesc('level')
            ->get();

        return view('livewire.admin.system-overview', [
            'roleCounts' => $roleCounts,
            'parentStudentLinks' => DB::table('parent_student')->count(),
            'subjectCount' => Subject::query()->count(),
            'skillCount' => Skill::query()->count(),
            'questionCount' => Question::query()->count(),
            'questionSources' => $questionSources,
            'classrooms' => $classrooms,
            'adaptiveConfig' => config('lms.adaptive'),
            'masteryConfig' => config('lms.mastery'),
        ]);
    }
}
