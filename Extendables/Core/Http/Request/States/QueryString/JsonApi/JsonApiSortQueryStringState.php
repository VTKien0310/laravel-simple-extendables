<?php

namespace App\Extendables\Core\Http\Request\States\QueryString\JsonApi;

use App\Extendables\Core\Http\Request\States\QueryString\SortCondition;
use App\Extendables\Core\Http\Request\States\QueryString\SortQueryStringState;
use App\Extendables\Core\Utils\SortDirectionEnum;
use Illuminate\Http\Request;

class JsonApiSortQueryStringState implements SortQueryStringState
{
    /**
     * @var SortCondition[]
     */
    private readonly array $sorts;

    /**
     * @param  mixed  $sortRequestData
     * @param  string  $dataSeparator
     */
    public function __construct(
        mixed $sortRequestData,
        private readonly string $dataSeparator = ','
    ) {
        if (! empty($sortRequestData) && is_string($sortRequestData)) {
            $this->sorts = $this->processRequestData($sortRequestData);
        } else {
            $this->sorts = [];
        }
    }

    /**
     * @param  string  $requestData
     * @return SortCondition[]
     */
    private function processRequestData(string $requestData): array
    {
        $requestData = explode($this->dataSeparator, $requestData);
        return array_map(
            fn(string $condition): SortCondition => $this->processCondition($condition),
            $requestData
        );
    }

    /**
     * @param  string  $condition
     * @return SortCondition
     */
    private function processCondition(string $condition): SortCondition
    {
        if (str_starts_with($condition, '-')) {
            return new SortCondition(substr($condition, 1), SortDirectionEnum::DESC);
        }

        return new SortCondition($condition, SortDirectionEnum::ASC);
    }

    /**
     * @inheritDoc
     */
    public function getSortConditions(): array
    {
        return $this->sorts;
    }

    /**
     * {@inheritDoc}
     */
    public function hasAllowedSortCondition(array $allowedSorts): bool
    {
        return array_any(
            $this->sorts,
            fn (SortCondition $sortCondition): bool => array_key_exists($sortCondition->field, $allowedSorts)
        );
    }
}
