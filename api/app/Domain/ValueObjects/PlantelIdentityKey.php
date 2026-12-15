<?php

namespace App\Domain\ValueObjects;

final class PlantelIdentityKey extends AbstractCompositeKey
{
    public function __construct(
        public readonly string $clavePlantel,
        public readonly string $tenantKey = 'ITNN'
    ) {}

    public function toOrderedSpParams(): array
    {
        return [$this->tenantKey, $this->clavePlantel];
    }

    public function toAssociativeArray(): array
    {
        return [
            'tenantKey' => $this->tenantKey,
            'clavePlantel' => $this->clavePlantel,
        ];
    }
}
