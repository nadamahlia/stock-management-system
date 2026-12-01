<?php

namespace App\DataTable;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * A resource declares the whitelist of columns (types, relations, aggregates),
 * its static filters and its base query. Everything else is generic.
 */
abstract class DataTableResource
{
    /** @var array<string, Column>|null */
    private ?array $columnIndex = null;

    /** Unique table name (used for export file names, column preferences...). */
    abstract public function name(): string;

    abstract public function baseQuery(): Builder;

    /**
     * @return list<Column>
     */
    abstract public function columns(): array;

    /** Resource-specific static filters (selects, checkboxes, global search...). */
    public function applyStaticFilters(Builder $query, Request $request): void {}

    /**
     * Normalised static filter values sent back to the frontend.
     *
     * @return array<string, string>
     */
    public function staticFilterState(Request $request): array
    {
        return [];
    }

    /**
     * Backward-compatible sort presets: preset => [columnKey, direction].
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public function legacySorts(): array
    {
        return [];
    }

    public function defaultSort(Builder $query): void
    {
        $query->orderByDesc($query->getModel()->getQualifiedKeyName());
    }

    /**
     * Relations / counts eager-loaded on the paginated rows only (not on aggregates).
     */
    public function decorateRows(Builder $query): void {}

    /** Value of an exported cell for the given model and column. */
    public function exportValue(Model $row, Column $column): mixed
    {
        return data_get($row, $column->attribute ?? $column->key);
    }

    public function column(string $key): ?Column
    {
        if ($this->columnIndex === null) {
            $this->columnIndex = [];

            foreach ($this->columns() as $column) {
                $this->columnIndex[$column->key] = $column;
            }
        }

        return $this->columnIndex[$key] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function columnsMeta(): array
    {
        return array_map(fn (Column $column) => $column->toArray(), $this->columns());
    }
}
