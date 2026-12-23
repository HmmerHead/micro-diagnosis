<?php

namespace Tests\Unit\Pagination;

use App\Modules\Pagination\Domain\Pagination;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PaginationTest extends TestCase
{
    public function test_it_uses_page_defaults(): void
    {
        $pagination = new Pagination;

        $this->assertSame(1, $pagination->page);
        $this->assertSame(20, $pagination->perPage);
    }

    public function test_it_rejects_an_invalid_page(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Pagination(page: 0);
    }

    public function test_it_rejects_too_many_items_per_page(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Pagination(perPage: 101);
    }
}
