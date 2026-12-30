<?php

namespace App\Services\QuestionSync;

use App\Models\Skill;
use App\Models\Subject;
use App\Support\QuestionCodeGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QuestionUpsertService
{
    /**
     * Upsert questions using (source, external_id) in batches so syncing thousands of items stays fast and idempotent.
     *
     * @param  list<array<string, mixed>>  $payloads
     * @return array{created: int, updated: int, total: int}
     */
    public function syncMany(array $payloads): array
    {
        if ($payloads === []) {
            return ['created' => 0, 'updated' => 0, 'total' => 0];
        }

        $subjectsByCode = Subject::query()->pluck('id', 'code');
        $skillsByCode = Skill::query()->get()->keyBy('code');

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($payloads, $subjectsByCode, $skillsByCode, &$created, &$updated): void {
            $now = Carbon::now()->toDateTimeString();
            $defaultTimeLimit = (int) config('lms.adaptive.default_time_limit_seconds', 90);

            $prepared = [];
            $externalIdsBySource = [];
            $generatedCodesInBatch = [];

            foreach ($payloads as $item) {
                $subjectCode = (string) ($item['subject_code'] ?? '');
                $subjectId = $subjectsByCode->get($subjectCode);

                if ($subjectId === null) {
                    throw new InvalidArgumentException("Kode mata pelajaran tidak ditemukan: {$subjectCode}");
                }

                $source = (string) ($item['source'] ?? 'dummy_json');
                $skillCodes = is_array($item['skill_codes'] ?? null) ? array_values($item['skill_codes']) : [];

                foreach ($skillCodes as $code) {
                    if (! $skillsByCode->has($code)) {
                        throw new InvalidArgumentException("Kode keterampilan Q-Matrix tidak ditemukan: {$code}");
                    }
                }

                $externalId = isset($item['external_id']) && trim((string) $item['external_id']) !== ''
                    ? strtoupper(trim((string) $item['external_id']))
                    : null;

                if ($externalId === null && isset($skillCodes[0])) {
                    $primarySkill = $skillsByCode->get($skillCodes[0]);
                    if ($primarySkill !== null) {
                        $candidate = QuestionCodeGenerator::forSkill($primarySkill);
                        while (isset($generatedCodesInBatch[$candidate])) {
                            $parts = explode('-', $candidate);
                            $num = ((int) array_pop($parts)) + 1;
                            $candidate = implode('-', $parts).'-'.str_pad((string) $num, 3, '0', STR_PAD_LEFT);
                        }
                        $generatedCodesInBatch[$candidate] = true;
                        $externalId = $candidate;
                    }
                }

                $explanation = is_array($item['explanation'] ?? null) ? $item['explanation'] : [];
                $options = is_array($item['options'] ?? null) ? array_values($item['options']) : [];

                $row = [
                    'subject_id' => (int) $subjectId,
                    'source' => $source,
                    'external_id' => $externalId,
                    'synced_at' => $now,
                    'type' => (string) ($item['type'] ?? 'mcq'),
                    'difficulty' => (string) ($item['difficulty'] ?? 'medium'),
                    'passage_text' => $item['passage_text'] ?? null,
                    'stem' => (string) ($item['stem'] ?? ''),
                    'image_path' => $item['image_path'] ?? null,
                    'time_limit_seconds' => (int) ($item['time_limit_seconds'] ?? $defaultTimeLimit),
                    'key_concept' => $explanation['key_concept'] ?? ($item['key_concept'] ?? null),
                    'solution_steps' => $explanation['solution_steps'] ?? ($item['solution_steps'] ?? null),
                    'quick_trick' => $explanation['quick_trick'] ?? ($item['quick_trick'] ?? null),
                    'is_active' => (bool) ($item['is_active'] ?? true),
                    'deleted_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $prepared[] = [
                    'row' => $row,
                    'options' => $options,
                    'skill_codes' => $skillCodes,
                ];

                if ($externalId !== null) {
                    $externalIdsBySource[$source][$externalId] = true;
                }
            }

            // Detect pre-existing (source, external_id) keys (including soft-deleted rows) for accurate created/updated totals.
            $existingKeys = [];
            foreach ($externalIdsBySource as $source => $extMap) {
                foreach (array_chunk(array_keys($extMap), 400) as $extChunk) {
                    $found = DB::table('questions')
                        ->where('source', $source)
                        ->whereIn('external_id', $extChunk)
                        ->pluck('external_id');

                    foreach ($found as $extId) {
                        $existingKeys[$source.'|'.$extId] = true;
                    }
                }
            }

            $keyedRows = [];
            $unkeyedEntries = [];

            foreach ($prepared as $entry) {
                $ext = $entry['row']['external_id'];
                if ($ext !== null) {
                    $composite = $entry['row']['source'].'|'.$ext;
                    if (isset($existingKeys[$composite])) {
                        $updated++;
                    } else {
                        $created++;
                        $existingKeys[$composite] = true;
                    }
                    $keyedRows[$composite] = $entry['row'];
                } else {
                    $created++;
                    $unkeyedEntries[] = $entry;
                }
            }

            // Chunk size 50 keeps bound parameters (50 * 17 = 850) safely below SQLite's 999 limit.
            $updateCols = [
                'subject_id',
                'synced_at',
                'type',
                'difficulty',
                'passage_text',
                'stem',
                'image_path',
                'time_limit_seconds',
                'key_concept',
                'solution_steps',
                'quick_trick',
                'is_active',
                'deleted_at',
                'updated_at',
            ];

            foreach (array_chunk(array_values($keyedRows), 50) as $chunk) {
                DB::table('questions')->upsert($chunk, ['source', 'external_id'], $updateCols);
            }

            // Resolve question IDs for all keyed items.
            $idByComposite = [];
            foreach ($externalIdsBySource as $source => $extMap) {
                foreach (array_chunk(array_keys($extMap), 400) as $extChunk) {
                    $pairs = DB::table('questions')
                        ->where('source', $source)
                        ->whereIn('external_id', $extChunk)
                        ->pluck('id', 'external_id');

                    foreach ($pairs as $extId => $qId) {
                        $idByComposite[$source.'|'.$extId] = (int) $qId;
                    }
                }
            }

            $affectedQuestionIds = [];
            $optionRows = [];
            $pivotRows = [];

            foreach ($prepared as $entry) {
                $ext = $entry['row']['external_id'];
                if ($ext === null) {
                    continue;
                }

                $qId = $idByComposite[$entry['row']['source'].'|'.$ext];
                $affectedQuestionIds[$qId] = true;

                foreach ($entry['options'] as $index => $option) {
                    $optionRows[] = [
                        'question_id' => $qId,
                        'label' => (string) ($option['label'] ?? (string) ($index + 1)),
                        'content' => (string) ($option['content'] ?? ''),
                        'is_correct' => (bool) ($option['is_correct'] ?? false),
                        'sort_order' => $index + 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $seenSkillIds = [];
                foreach ($entry['skill_codes'] as $index => $code) {
                    $skillId = (int) $skillsByCode->get($code)->id;
                    if (isset($seenSkillIds[$skillId])) {
                        continue;
                    }
                    $seenSkillIds[$skillId] = true;
                    $pivotRows[] = [
                        'question_id' => $qId,
                        'skill_id' => $skillId,
                        'is_primary' => $index === 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach ($unkeyedEntries as $entry) {
                $qId = (int) DB::table('questions')->insertGetId($entry['row']);
                foreach ($entry['options'] as $index => $option) {
                    $optionRows[] = [
                        'question_id' => $qId,
                        'label' => (string) ($option['label'] ?? (string) ($index + 1)),
                        'content' => (string) ($option['content'] ?? ''),
                        'is_correct' => (bool) ($option['is_correct'] ?? false),
                        'sort_order' => $index + 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                foreach ($entry['skill_codes'] as $index => $code) {
                    $pivotRows[] = [
                        'question_id' => $qId,
                        'skill_id' => (int) $skillsByCode->get($code)->id,
                        'is_primary' => $index === 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // Replace options and Q-Matrix links cleanly in batches.
            foreach (array_chunk(array_keys($affectedQuestionIds), 400) as $idChunk) {
                DB::table('question_options')->whereIn('question_id', $idChunk)->delete();
                DB::table('question_skill')->whereIn('question_id', $idChunk)->delete();
            }

            foreach (array_chunk($optionRows, 120) as $optChunk) {
                DB::table('question_options')->insert($optChunk);
            }

            foreach (array_chunk($pivotRows, 150) as $pivChunk) {
                DB::table('question_skill')->insert($pivChunk);
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'total' => $created + $updated,
        ];
    }
}
