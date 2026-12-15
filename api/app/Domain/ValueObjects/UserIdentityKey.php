<?php

namespace App\Domain\ValueObjects;

final class UserIdentityKey extends AbstractCompositeKey
{
    public function __construct(
        public readonly string $curp,
        public readonly string $tenantKey = 'ITNN'
    ) {}

    public function toOrderedSpParams(): array
    {
        return [$this->tenantKey, $this->curp];
    }

    public function toAssociativeArray(): array
    {
        return [
            'tenantKey' => $this->tenantKey,
            'curp' => $this->curp,
        ];
    }
}
