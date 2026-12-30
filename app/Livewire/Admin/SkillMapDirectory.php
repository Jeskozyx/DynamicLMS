<?php

namespace App\Livewire\Admin;

use App\Enums\DifficultyLevel;
use App\Models\Subject;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Struktur Skill Map')]
class SkillMapDirectory extends Component
{
    public function render(): View
    {
        $subjects = Subject::query()
            ->with([
                'topics.skills.prerequisites',
                'topics.skills.questions',
                'topics.skills.learningMaterials',
            ])
            ->orderBy('name')
            ->get();

        return view('livewire.admin.skill-map-directory', [
            'subjects' => $subjects,
            'difficulties' => DifficultyLevel::cases(),
            'minReserve' => (int) config('lms.q_matrix.min_questions_per_level', 3),
        ]);
    }
}
