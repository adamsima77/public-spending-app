<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class CodeOptionsData
{
    public function __construct(
        public ?string $search = null,
        public ?string $selectedCode = null,
    ) {}
}
