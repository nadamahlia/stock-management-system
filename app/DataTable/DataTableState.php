<?php

namespace App\DataTable;

/**
 * Normalised, validated DataTable request state.
 */
final class DataTableState
{
    /**
     * @param  list<array{column: string, operator: string, value: string|null}>  $filters
     */
    public function __construct(
        public readonly array $filters,
        public readonly ?string $sort,
        public readonly string $direction,
        public readonly int $perPage,
        public readonly int $page,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'filters' => $this->filters,
            'sort' => $this->sort,
            'direction' => $this->direction,
            'per_page' => $this->perPage,
            'page' => $this->page,
        ];
    }
}
