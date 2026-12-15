<?php

namespace App\Application\DTOs\Pagination;

final readonly class PaginatedResult
{
    /**
     * @param array<int, mixed> $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $perPage = 15,
        public int $currentPage = 1
    ) {}

    public function lastPage(): int
    {
        return (int) max(1, ceil($this->total / max(1, $this->perPage)));
    }

    public function hasMorePages(): bool
    {
        return $this->currentPage < $this->lastPage();
    }
}
