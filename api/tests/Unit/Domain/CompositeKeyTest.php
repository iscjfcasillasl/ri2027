<?php

namespace Tests\Unit\Domain;

use App\Domain\ValueObjects\PlantelIdentityKey;
use App\Domain\ValueObjects\UserIdentityKey;
use PHPUnit\Framework\TestCase;

class CompositeKeyTest extends TestCase
{
    public function test_user_identity_key_formats_composite_string_and_params(): void
    {
        $key = new UserIdentityKey(curp: 'ADMI010101HNNSXX01', tenantKey: 'ITNN');

        $this->assertSame('ITNN::ADMI010101HNNSXX01', $key->toCompositeString());
        $this->assertSame(['ITNN', 'ADMI010101HNNSXX01'], $key->toOrderedSpParams());
        $this->assertSame([
            'tenantKey' => 'ITNN',
            'curp' => 'ADMI010101HNNSXX01',
        ], $key->toAssociativeArray());
        $this->assertSame('ITNN::ADMI010101HNNSXX01', (string) $key);
    }

    public function test_composite_key_equality(): void
    {
        $key1 = new UserIdentityKey('ADMI010101HNNSXX01', 'ITNN');
        $key2 = new UserIdentityKey('ADMI010101HNNSXX01', 'ITNN');
        $key3 = new UserIdentityKey('OTRO010101HNNSXX02', 'ITNN');

        $this->assertTrue($key1->equals($key2));
        $this->assertFalse($key1->equals($key3));
    }

    public function test_plantel_identity_key(): void
    {
        $plantelKey = new PlantelIdentityKey('18DIT0002Z', 'ITNN');

        $this->assertSame('ITNN::18DIT0002Z', $plantelKey->toCompositeString());
        $this->assertSame(['ITNN', '18DIT0002Z'], $plantelKey->toOrderedSpParams());
    }
}
