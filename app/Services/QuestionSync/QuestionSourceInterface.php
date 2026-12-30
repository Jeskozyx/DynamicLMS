<?php

namespace App\Services\QuestionSync;

interface QuestionSourceInterface
{
    /**
     * @return list<array<string, mixed>>
     */
    public function fetch(): array;
}
