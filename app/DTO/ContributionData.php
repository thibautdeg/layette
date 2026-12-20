<?php

namespace App\DTO;

use App\Enums\ContributionType;

class ContributionData
{
    public function __construct(
        public ContributionType $type,
        public string $name,
        public string $email,
        public ?int $amount,
        public ?string $message,
        public ?string $togetherWith,
    ) {}
}
