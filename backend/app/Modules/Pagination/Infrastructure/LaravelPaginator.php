<?php

namespace App\Modules\Pagination\Infrastructure;

use App\Modules\Pagination\Contracts\PaginatesResults;
use App\Modules\Pagination\Domain\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as LengthAwarePaginatorContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

final class LaravelPaginator implements PaginatesResults
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginatorContract<int, TModel>
     */
    public function paginateQuery(
        Builder $query,
        Pagination $pagination,
    ): LengthAwarePaginatorContract {
        return $query
            ->paginate(
                $pagination->perPage,
                ['*'],
                'page',
                $pagination->page,
            )
            ->withQueryString();
    }

    /**
     * @template TValue
     *
     * @param  Collection<int, TValue>  $items
     * @return LengthAwarePaginatorContract<int, TValue>
     */
    public function paginateCollection(
        Collection $items,
        Pagination $pagination,
    ): LengthAwarePaginatorContract {
        $pageItems = $items
            ->slice(($pagination->page - 1) * $pagination->perPage, $pagination->perPage)
            ->values();

        return (new LengthAwarePaginator(
            $pageItems,
            $items->count(),
            $pagination->perPage,
            $pagination->page,
            [
                'pageName' => 'page',
                'path' => Paginator::resolveCurrentPath(),
            ],
        ))->withQueryString();
    }
}
