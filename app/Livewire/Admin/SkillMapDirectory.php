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
    public string $topicFilter = 'all';

    public function render(): View
    {
        $subjects = Subject::query()
            ->with([
                'topics' => static fn ($query) => $query
                    ->with([
                        'skills' => static fn ($sq) => $sq
                            ->with(['prerequisites', 'questions', 'learningMaterials'])
                            ->orderBy('sort_order'),
                    ])
                    ->orderBy('sort_order'),
            ])
            ->orderBy('id')
            ->get();

        return view('livewire.admin.skill-map-directory', [
            'subjects' => $subjects,
            'difficulties' => DifficultyLevel::cases(),
            'minReserve' => (int) config('lms.q_matrix.min_questions_per_level', 3),
        ]);
    }
}
