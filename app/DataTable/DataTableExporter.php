<?php

namespace App\DataTable;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exports a DataTable resource respecting active filters, sort order,
 * visible columns, and row selection. Uses Maatwebsite Excel (.xlsx) up to
 * the configured threshold, and streams chunked CSV above the threshold.
 */
final class DataTableExporter
{
    public static function download(DataTableResource $resource, Request $request): BinaryFileResponse|StreamedResponse
    {
        $table = DataTable::make($resource, $request);
        $columns = self::resolveColumns($resource, $request);
        $query = $table->sortedQuery();
        $resource->decorateRows($query);

        self::applySelection($query, $request);

        $total = (clone $table->filteredQuery())
            ->tap(fn (Builder $q) => self::applySelection($q, $request))
            ->toBase()
            ->getCountForPagination();

        $threshold = (int) config('datatable.export_stream_threshold', 5000);
        $baseFilename = $resource->name().'-'.now()->format('Y-m-d-His');

        if ($total > $threshold) {
            return self::streamCsv($resource, $query, $columns, "{$baseFilename}.csv");
        }

        $response = Excel::download(
            new DataTableSheetExport($resource, $query, $columns),
            "{$baseFilename}.xlsx",
        );
        $response->headers->set('X-Export-Mode', 'excel');

        return $response;
    }

    /**
     * @return list<Column>
     */
    private static function resolveColumns(DataTableResource $resource, Request $request): array
    {
        $exportableByKey = [];

        foreach ($resource->columns() as $column) {
            if ($column->exportable) {
                $exportableByKey[$column->key] = $column;
            }
        }

        $requested = $request->input('columns');

        if (is_string($requested)) {
            $requested = array_values(array_filter(array_map('trim', explode(',', $requested)), static fn (string $v): bool => $v !== ''));
        }

        if ($requested === null || $requested === []) {
            $defaultVisible = array_values(array_filter(
                $exportableByKey,
                static fn (Column $column): bool => ! $column->hiddenByDefault,
            ));

            return $defaultVisible !== [] ? $defaultVisible : array_values($exportableByKey);
        }

        if (! is_array($requested)) {
            throw new InvalidDataTableQuery(['columns' => 'La liste des colonnes à exporter est invalide.']);
        }

        $selected = [];

        foreach ($requested as $key) {
            if (! is_string($key) || ! isset($exportableByKey[$key])) {
                throw new InvalidDataTableQuery(['columns' => 'Colonne d’export non autorisée.']);
            }
            $selected[$key] = $exportableByKey[$key];
        }

        if ($selected === []) {
            throw new InvalidDataTableQuery(['columns' => 'Au moins une colonne doit être sélectionnée pour l’export.']);
        }

        return array_values($selected);
    }

    private static function applySelection(Builder $query, Request $request): void
    {
        if ($request->boolean('all')) {
            $excluded = self::parseIds($request->input('excluded_ids', []), 'excluded_ids');

            if ($excluded !== []) {
                $query->whereNotIn($query->getModel()->getQualifiedKeyName(), $excluded);
            }

            return;
        }

        if (! $request->filled('ids')) {
            return;
        }

        $ids = self::parseIds($request->input('ids'), 'ids');

        if ($ids !== []) {
            $query->whereIn($query->getModel()->getQualifiedKeyName(), $ids);
        }
    }

    /**
     * @return list<int>
     */
    private static function parseIds(mixed $raw, string $field): array
    {
        if (is_string($raw)) {
            $raw = array_values(array_filter(array_map('trim', explode(',', $raw)), static fn (string $v): bool => $v !== ''));
        }

        if (! is_array($raw)) {
            throw new InvalidDataTableQuery([$field => 'La sélection d’identifiants est invalide.']);
        }

        $ids = [];

        foreach ($raw as $value) {
            if (! is_scalar($value) || ! ctype_digit((string) $value) || (int) $value < 1) {
                throw new InvalidDataTableQuery([$field => 'Identifiant de ligne invalide.']);
            }
            $ids[] = (int) $value;
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<Column>  $columns
     */
    private static function streamCsv(
        DataTableResource $resource,
        Builder $query,
        array $columns,
        string $filename,
    ): StreamedResponse {
        $chunkSize = (int) config('datatable.chunk_size', 500);

        return response()->streamDownload(function () use ($resource, $query, $columns, $chunkSize): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM so Microsoft Excel opens accented characters properly.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, array_map(static fn (Column $c): string => $c->label, $columns), ';');

            $page = 1;

            do {
                $rows = (clone $query)->forPage($page, $chunkSize)->get();

                /** @var Model $row */
                foreach ($rows as $row) {
                    $line = array_map(
                        static fn (Column $c): mixed => $resource->exportValue($row, $c),
                        $columns,
                    );
                    fputcsv($handle, $line, ';');
                }

                $page++;
            } while ($rows->count() === $chunkSize);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Export-Mode' => 'streamed',
        ]);
    }
}
