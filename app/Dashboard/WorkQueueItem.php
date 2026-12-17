<?php

namespace App\Dashboard;

final readonly class WorkQueueItem
{
    public function __construct(
        public string $key,
        public string $label,
        public ?string $detail,
        public ?int $count,
        public string $url,
        public string $color,
    ) {}
}
