<?php

declare(strict_types=1);

namespace App\DataTable;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

final class DataTableSheetExport implements FromQuery, ShouldAutoSize, WithCustomChunkSize, WithHeadings, WithMapping
{
    /**
     * @param  list<Column>  $columns
     */
    public function __construct(
        private readonly DataTableResource $resource,
        private readonly EloquentBuilder $query,
        private readonly array $columns,
    ) {}

    public function query(): Builder|EloquentBuilder|Relation
    {
        return $this->query;
    }

    public function chunkSize(): int
    {
        return (int) config('datatable.chunk_size', 500);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(static fn (Column $column): string => $column->label, $this->columns);
    }

    /**
     * @return list<mixed>
     */
    public function map(mixed $row): array
    {
        /** @var Model $row */
        return array_map(
            fn (Column $column): mixed => $this->resource->exportValue($row, $column),
            $this->columns,
        );
    }
}
