<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class Pages
{
    public static function map(LengthAwarePaginator $paginator, callable $callback): array
    {
        return [
            'data' => $paginator->getCollection()->map($callback)->values()->all(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'links' => $paginator->linkCollection()->map(fn ($link) => [
                'url' => $link['url'],
                'label' => trim(strip_tags((string) $link['label'])),
                'active' => (bool) $link['active'],
            ])->values()->all(),
        ];
    }
}
