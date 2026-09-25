<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Formata um paginador do Laravel no formato Page<T> do Spring Data.
 *
 * O contrato do Spring é consumido pelo front-end e é preservado aqui:
 *   { content, pageable, last, totalPages, totalElements, size, number,
 *     sort, first, numberOfElements, empty }
 *
 * Observação: no Spring, `number` e `pageNumber` são base 0.
 */
class SpringPage
{
    public static function fromPaginator(LengthAwarePaginator $paginator, array $content): array
    {
        $pageNumber = $paginator->currentPage() - 1;
        $pageSize = $paginator->perPage();
        $totalElements = $paginator->total();
        $totalPages = $paginator->lastPage();
        $hasSort = true;

        $sort = [
            'empty' => ! $hasSort,
            'sorted' => $hasSort,
            'unsorted' => ! $hasSort,
        ];

        return [
            'content' => $content,
            'pageable' => [
                'sort' => $sort,
                'offset' => $pageNumber * $pageSize,
                'pageNumber' => $pageNumber,
                'pageSize' => $pageSize,
                'paged' => true,
                'unpaged' => false,
            ],
            'last' => $pageNumber >= ($totalPages - 1),
            'totalPages' => $totalPages,
            'totalElements' => $totalElements,
            'size' => $pageSize,
            'number' => $pageNumber,
            'sort' => $sort,
            'first' => $pageNumber === 0,
            'numberOfElements' => count($content),
            'empty' => count($content) === 0,
        ];
    }
}
