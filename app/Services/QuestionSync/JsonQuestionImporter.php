<?php

namespace App\Services\QuestionSync;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use JsonException;

class JsonQuestionImporter implements QuestionSourceInterface
{
    public function __construct(public string $filePath) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function fetch(): array
    {
        if (! File::exists($this->filePath)) {
            throw new InvalidArgumentException("Berkas soal JSON tidak ditemukan: {$this->filePath}");
        }

        try {
            $decoded = json_decode(File::get($this->filePath), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException("Format JSON soal tidak valid: {$exception->getMessage()}", 0, $exception);
        }

        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Berkas soal JSON harus berupa daftar objek soal.');
        }

        return array_values(array_filter($decoded, static fn (mixed $item): bool => is_array($item)));
    }
}
