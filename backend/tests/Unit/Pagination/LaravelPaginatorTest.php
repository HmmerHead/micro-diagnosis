<?php

namespace Tests\Unit\Pagination;

use App\Modules\Pagination\Domain\Pagination;
use App\Modules\Pagination\Infrastructure\LaravelPaginator;
use Tests\TestCase;

class LaravelPaginatorTest extends TestCase
{
    public function test_it_paginates_a_collection_and_preserves_metadata(): void
    {
        $paginator = (new LaravelPaginator)->paginateCollection(
            collect(range(1, 7)),
            new Pagination(page: 2, perPage: 3),
        );

        $this->assertSame([4, 5, 6], $paginator->items());
        $this->assertSame(2, $paginator->currentPage());
        $this->assertSame(3, $paginator->perPage());
        $this->assertSame(7, $paginator->total());
        $this->assertSame(3, $paginator->lastPage());
    }

    public function test_it_returns_an_empty_page_after_the_last_item(): void
    {
        $paginator = (new LaravelPaginator)->paginateCollection(
            collect(range(1, 2)),
            new Pagination(page: 3, perPage: 2),
        );

        $this->assertSame([], $paginator->items());
        $this->assertSame(2, $paginator->total());
    }
}
