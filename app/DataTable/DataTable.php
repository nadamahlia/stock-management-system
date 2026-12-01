<?php

namespace App\DataTable;

use App\Support\Decimal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Orchestrates a DataTable request: validation, filtering, sorting,
 * server-side pagination and SQL aggregates.
 */
final class DataTable
{
    public readonly DataTableState $state;

    private readonly QueryFilter $filter;

    private readonly Builder $filtered;

    public function __construct(
        public readonly DataTableResource $resource,
        Request $request,
    ) {
        $this->filter = new QueryFilter($resource);
        $this->state = $this->filter->parse($request);

        $query = $resource->baseQuery();
        $resource->applyStaticFilters($query, $request);
        $this->filter->applyFilters($query, $this->state->filters);

        $this->filtered = $query;
    }

    public static function make(DataTableResource $resource, Request $request): self
    {
        return new self($resource, $request);
    }

    /** Filtered, unsorted query (fresh clone). */
    public function filteredQuery(): Builder
    {
        return clone $this->filtered;
    }

    /** Filtered and sorted query (fresh clone). */
    public function sortedQuery(): Builder
    {
        $query = $this->filteredQuery();
        $this->filter->applySort($query, $this->state->sort, $this->state->direction);

        return $query;
    }

    /**
     * Server-side pagination only. A page beyond the last one is clamped to the last page.
     */
    public function paginate(): LengthAwarePaginator
    {
        $query = $this->sortedQuery();
        $this->resource->decorateRows($query);

        $paginator = (clone $query)->paginate($this->state->perPage, ['*'], 'page', $this->state->page);

        if ($this->state->page > 1 && $paginator->lastPage() < $this->state->page) {
            $paginator = (clone $query)->paginate($this->state->perPage, ['*'], 'page', $paginator->lastPage());
        }

        return $paginator->withQueryString();
    }

    /**
     * Declarative aggregates computed in SQL: on the current page rows and on the whole filtered set.
     *
     * @return array{page: array<string, array<string, int|string|null>>, global: array<string, array<string, int|string|null>>}
     */
    public function aggregates(LengthAwarePaginator $paginator): array
    {
        $model = $this->filtered->getModel();
        $pageIds = collect($paginator->items())->map(fn ($row) => $row->getKey())->all();

        $pageQuery = $this->resource->baseQuery()->whereIn($model->getQualifiedKeyName(), $pageIds);

        return [
            'page' => $this->computeAggregates($pageQuery),
            'global' => $this->computeAggregates($this->filteredQuery()),
        ];
    }

    /**
     * Compute SQL aggregates strictly on the user-selected rows (explicit IDs across pages,
     * or all filtered rows minus excluded IDs).
     *
     * @return array<string, array<string, int|string|null>>
     */
    public function selectionAggregates(Request $request): array
    {
        $keyName = $this->filtered->getModel()->getQualifiedKeyName();

        if ($request->boolean('all')) {
            $query = $this->filteredQuery();
            $rawExcluded = $request->input('excluded_ids', []);

            if (is_array($rawExcluded) && $rawExcluded !== []) {
                $excluded = array_values(array_filter(
                    array_map(static fn (mixed $v): ?int => is_scalar($v) && ctype_digit((string) $v) ? (int) $v : null, $rawExcluded),
                    static fn (?int $v): bool => $v !== null && $v > 0,
                ));

                if ($excluded !== []) {
                    $query->whereNotIn($keyName, $excluded);
                }
            }

            return $this->computeAggregates($query);
        }

        $rawIds = $request->input('ids', []);

        if (is_string($rawIds)) {
            $rawIds = explode(',', $rawIds);
        }

        $ids = is_array($rawIds)
            ? array_values(array_filter(
                array_map(static fn (mixed $v): ?int => is_scalar($v) && ctype_digit((string) $v) ? (int) $v : null, $rawIds),
                static fn (?int $v): bool => $v !== null && $v > 0,
            ))
            : [];

        if ($ids === []) {
            return [];
        }

        $query = $this->resource->baseQuery()->whereIn($keyName, $ids);

        return $this->computeAggregates($query);
    }

    /**
     * Props sent to the frontend DataTable component.
     *
     * @return array<string, mixed>
     */
    public function meta(LengthAwarePaginator $paginator): array
    {
        return [
            'name' => $this->resource->name(),
            'columns' => $this->resource->columnsMeta(),
            'perPageOptions' => config('datatable.per_page_options'),
            'state' => [
                ...$this->state->toArray(),
                'page' => $paginator->currentPage(),
            ],
        ];
    }

    /**
     * @return array<string, array<string, int|string|null>>
     */
    private function computeAggregates(Builder $query): array
    {
        $grammar = $query->getQuery()->getGrammar();
        $selects = [];
        $map = [];

        foreach ($this->resource->columns() as $column) {
            foreach ($column->aggregates as $aggregate) {
                $alias = "{$column->key}__{$aggregate}";
                $selects[] = strtoupper($aggregate).'('.$column->sqlExpression($query).') as '.$grammar->wrap($alias);
                $map[$alias] = [$column->key, $aggregate];
            }
        }

        if ($selects === []) {
            return [];
        }

        $row = (array) $query->reorder()->toBase()->selectRaw(implode(', ', $selects))->first();
        $result = [];

        foreach ($map as $alias => [$key, $aggregate]) {
            $value = $row[$alias] ?? null;

            $result[$key][$aggregate] = $aggregate === 'count'
                ? (int) $value
                : Decimal::round($value);
        }

        return $result;
    }
}
