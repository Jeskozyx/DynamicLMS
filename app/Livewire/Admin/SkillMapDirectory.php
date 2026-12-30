<?php

namespace App\Livewire\Admin;

use App\Enums\DifficultyLevel;
use App\Models\Subject;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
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
                            ->with(['prerequisites', 'learningMaterials'])
                            ->orderBy('sort_order'),
                    ])
                    ->orderBy('sort_order'),
            ])
            ->orderBy('id')
            ->get();

        $questionCounts = DB::table('question_skill')
            ->join('questions', 'questions.id', '=', 'question_skill.question_id')
            ->whereNull('questions.deleted_at')
            ->selectRaw('question_skill.skill_id, questions.difficulty, COUNT(*) as total')
            ->groupBy('question_skill.skill_id', 'questions.difficulty')
            ->get()
            ->groupBy('skill_id')
            ->map(static fn ($rows): array => [
                'easy' => (int) ($rows->firstWhere('difficulty', DifficultyLevel::Easy->value)?->total ?? 0),
                'medium' => (int) ($rows->firstWhere('difficulty', DifficultyLevel::Medium->value)?->total ?? 0),
                'hard' => (int) ($rows->firstWhere('difficulty', DifficultyLevel::Hard->value)?->total ?? 0),
            ])
            ->all();

        return view('livewire.admin.skill-map-directory', [
            'subjects' => $subjects,
            'questionCounts' => $questionCounts,
            'difficulties' => DifficultyLevel::cases(),
            'minReserve' => (int) config('lms.q_matrix.min_questions_per_level', 3),
        ]);
    }
}
