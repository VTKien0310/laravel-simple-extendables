<?php

namespace App\Extendables\Core\Http\Request\States\QueryString;

interface SortQueryStringState
{
    /**
     * @return SortCondition[]
     */
    function getSortConditions(): array;

    /**
     * Whether any requested sort condition names a field in the given allow-list.
     *
     * @param  array<string, mixed>  $allowedSorts  Allowed sorts keyed by field name.
     */
    public function hasAllowedSortCondition(array $allowedSorts): bool;
}
