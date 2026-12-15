<?php

namespace App\Application\DTOs\Planteles;

final readonly class PlantelFilterCriteriaDTO
{
    public function __construct(
        public string $tenantCode = 'ITNN',
        public string $subsistemaCode = '',
        public string $searchTerm = '',
        public bool $soloParticipantes = false,
        public int $page = 1,
        public int $perPage = 15
    ) {}

    public function offset(): int
    {
        return max(0, ($this->page - 1) * $this->perPage);
    }
}
