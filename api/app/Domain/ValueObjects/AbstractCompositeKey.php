<?php

namespace App\Domain\ValueObjects;

abstract class AbstractCompositeKey implements CompositeKeyInterface
{
    public function toCompositeString(): string
    {
        return implode('::', array_map('strval', $this->toOrderedSpParams()));
    }

    public function equals(CompositeKeyInterface $other): bool
    {
        if (get_class($this) !== get_class($other)) {
            return false;
        }

        return $this->toCompositeString() === $other->toCompositeString();
    }

    public function __toString(): string
    {
        return $this->toCompositeString();
    }
}
