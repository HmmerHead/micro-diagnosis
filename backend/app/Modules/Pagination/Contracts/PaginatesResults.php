<?php

namespace App\Modules\Pagination\Contracts;

use App\Modules\Pagination\Domain\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

interface PaginatesResults
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginateQuery(Builder $query, Pagination $pagination): LengthAwarePaginator;

    /**
     * @template TValue
     *
     * @param  Collection<int, TValue>  $items
     * @return LengthAwarePaginator<int, TValue>
     */
    public function paginateCollection(Collection $items, Pagination $pagination): LengthAwarePaginator;
}
