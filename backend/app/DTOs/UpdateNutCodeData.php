<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class UpdateNutCodeData
{
    public function __construct(
        public int $nutCodeId,
        public string $code,
        public string $nameSk,
        public int $level,
        public ?string $parentCode = null,
    ) {}

    /** @return array{code: string, name_sk: string, level: int, parent_code: ?string} */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name_sk' => $this->nameSk,
            'level' => $this->level,
            'parent_code' => $this->parentCode,
        ];
    }
}
