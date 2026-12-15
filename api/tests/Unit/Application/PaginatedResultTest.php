<?php

namespace Tests\Unit\Application;

use App\Application\DTOs\Pagination\PaginatedResult;
use PHPUnit\Framework\TestCase;

class PaginatedResultTest extends TestCase
{
    public function test_paginated_result_calculates_pages(): void
    {
        $result = new PaginatedResult(
            items: ['item1', 'item2', 'item3'],
            total: 35,
            perPage: 10,
            currentPage: 2
        );

        $this->assertSame(4, $result->lastPage());
        $this->assertTrue($result->hasMorePages());
        $this->assertCount(3, $result->items);
    }
}
