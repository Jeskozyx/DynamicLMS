<?php

namespace App\Services\QuestionSync;

use App\Models\Question;
use App\Models\Skill;
use App\Models\Subject;
use App\Support\QuestionCodeGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QuestionUpsertService
{
    /**
     * Upsert questions using (source, external_id) so repeated JSON or API syncs remain idempotent.
     *
     * @param  list<array<string, mixed>>  $payloads
     * @return array{created: int, updated: int, total: int}
     */
    public function syncMany(array $payloads): array
    {
        $subjectsByCode = Subject::query()->pluck('id', 'code');
        $skillsByCode = Skill::query()->pluck('id', 'code');

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($payloads, $subjectsByCode, $skillsByCode, &$created, &$updated): void {
            $syncedAt = Carbon::now();

            foreach ($payloads as $item) {
                $subjectCode = (string) ($item['subject_code'] ?? '');
                $subjectId = $subjectsByCode->get($subjectCode);

                if ($subjectId === null) {
                    throw new InvalidArgumentException("Kode mata pelajaran tidak ditemukan: {$subjectCode}");
                }

                $source = (string) ($item['source'] ?? 'dummy_json');
                $skillCodes = is_array($item['skill_codes'] ?? null) ? $item['skill_codes'] : [];
                $externalId = isset($item['external_id']) && trim((string) $item['external_id']) !== ''
                    ? strtoupper(trim((string) $item['external_id']))
                    : null;

                if ($externalId === null && isset($skillCodes[0], $skillsByCode[$skillCodes[0]])) {
                    $primarySkill = Skill::query()->find($skillsByCode[$skillCodes[0]]);
                    if ($primarySkill !== null) {
                        $externalId = QuestionCodeGenerator::forSkill($primarySkill);
                    }
                }

                $explanation = is_array($item['explanation'] ?? null) ? $item['explanation'] : [];

                $attributes = [
                    'subject_id' => $subjectId,
                    'source' => $source,
                    'external_id' => $externalId,
                    'synced_at' => $syncedAt,
                    'type' => (string) ($item['type'] ?? 'mcq'),
                    'difficulty' => (string) ($item['difficulty'] ?? 'medium'),
                    'passage_text' => $item['passage_text'] ?? null,
                    'stem' => (string) ($item['stem'] ?? ''),
                    'image_path' => $item['image_path'] ?? null,
                    'time_limit_seconds' => (int) ($item['time_limit_seconds'] ?? config('lms.adaptive.default_time_limit_seconds', 90)),
                    'key_concept' => $explanation['key_concept'] ?? ($item['key_concept'] ?? null),
                    'solution_steps' => $explanation['solution_steps'] ?? ($item['solution_steps'] ?? null),
                    'quick_trick' => $explanation['quick_trick'] ?? ($item['quick_trick'] ?? null),
                    'is_active' => (bool) ($item['is_active'] ?? true),
                ];

                if ($externalId !== null) {
                    $question = Question::withTrashed()
                        ->where('source', $source)
                        ->where('external_id', $externalId)
                        ->first();

                    if ($question !== null) {
                        if ($question->trashed()) {
                            $question->restore();
                        }
                        $question->fill($attributes)->save();
                        $updated++;
                    } else {
                        $question = Question::query()->create($attributes);
                        $created++;
                    }
                } else {
                    $question = Question::query()->create($attributes);
                    $created++;
                }

                $this->syncOptions($question, is_array($item['options'] ?? null) ? $item['options'] : []);
                $this->syncSkills($question, is_array($item['skill_codes'] ?? null) ? $item['skill_codes'] : [], $skillsByCode->all());
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'total' => $created + $updated,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $options
     */
    private function syncOptions(Question $question, array $options): void
    {
        $question->options()->delete();

        foreach ($options as $index => $option) {
            $question->options()->create([
                'label' => (string) ($option['label'] ?? (string) ($index + 1)),
                'content' => (string) ($option['content'] ?? ''),
                'is_correct' => (bool) ($option['is_correct'] ?? false),
                'sort_order' => $index + 1,
            ]);
        }
    }

    /**
     * @param  list<string>  $skillCodes
     * @param  array<string, int>  $skillsByCode
     */
    private function syncSkills(Question $question, array $skillCodes, array $skillsByCode): void
    {
        $pivotData = [];

        foreach ($skillCodes as $index => $code) {
            if (! isset($skillsByCode[$code])) {
                throw new InvalidArgumentException("Kode keterampilan Q-Matrix tidak ditemukan: {$code}");
            }

            $pivotData[$skillsByCode[$code]] = [
                'is_primary' => $index === 0,
            ];
        }

        $question->skills()->sync($pivotData);
    }
}
