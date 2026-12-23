<?php

namespace App\Modules\Pagination\Domain;

use InvalidArgumentException;

final readonly class Pagination
{
    public const int DEFAULT_PAGE = 1;

    public const int DEFAULT_PER_PAGE = 20;

    public const int MAX_PER_PAGE = 100;

    public function __construct(
        public int $page = self::DEFAULT_PAGE,
        public int $perPage = self::DEFAULT_PER_PAGE,
    ) {
        if ($page < 1) {
            throw new InvalidArgumentException('Page must be greater than zero.');
        }

        if ($perPage < 1 || $perPage > self::MAX_PER_PAGE) {
            throw new InvalidArgumentException(sprintf(
                'Items per page must be between 1 and %d.',
                self::MAX_PER_PAGE,
            ));
        }
    }
}
