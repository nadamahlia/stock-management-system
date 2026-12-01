<?php

namespace App\DataTable;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Runs a bulk action either on an explicit list of IDs or on "all filtered results"
 * recalculated server-side, checking permissions and business constraints row by row.
 */
final class BulkActionRunner
{
    /**
     * @param  array<string, Closure(Model): (?string)>  $actions  Map of action name => handler returning null on success or a refusal reason string.
     * @param  Closure(Model): bool  $authorizeRow  Row-level authorization check.
     * @param  Closure(Model): string  $rowLabel  Human-readable label for reporting.
     * @return array{
     *     action: string,
     *     total: int,
     *     succeeded: int,
     *     refused: int,
     *     refused_rows: list<array{id: int|string, label: string, reason: string}>
     * }
     */
    public static function run(
        DataTableResource $resource,
        Request $request,
        array $actions,
        Closure $authorizeRow,
        Closure $rowLabel,
    ): array {
        $action = $request->input('action');

        if (! is_string($action) || ! isset($actions[$action])) {
            throw new InvalidDataTableQuery([
                'action' => 'Action groupée non autorisée.',
            ]);
        }

        $selectAll = $request->boolean('all');

        if ($selectAll) {
            $table = DataTable::make($resource, $request);
            $query = $table->filteredQuery();

            $excludedIds = self::validateIdList($request->input('excluded_ids', []), 'excluded_ids', allowEmpty: true);

            if ($excludedIds !== []) {
                $query->whereNotIn($query->getModel()->getQualifiedKeyName(), $excludedIds);
            }
        } else {
            $ids = self::validateIdList($request->input('ids'), 'ids', allowEmpty: false);
            $query = $resource->baseQuery()->whereIn(
                $resource->baseQuery()->getModel()->getQualifiedKeyName(),
                $ids,
            );
        }

        $handler = $actions[$action];
        $chunkSize = (int) config('datatable.chunk_size', 500);

        $succeeded = 0;
        $refusedRows = [];

        // Snapshot target IDs first so mutations (e.g. delete or status update) don't shift pagination.
        $keyName = $query->getModel()->getKeyName();
        $targetIds = (clone $query)
            ->reorder()
            ->orderBy($query->getModel()->getQualifiedKeyName())
            ->pluck($query->getModel()->getQualifiedKeyName())
            ->all();

        foreach (array_chunk($targetIds, $chunkSize) as $idChunk) {
            $rows = $resource->baseQuery()
                ->whereIn($query->getModel()->getQualifiedKeyName(), $idChunk)
                ->orderBy($query->getModel()->getQualifiedKeyName())
                ->get();

            /** @var Model $row */
            foreach ($rows as $row) {
                if (! $authorizeRow($row)) {
                    $refusedRows[] = [
                        'id' => $row->getAttribute($keyName),
                        'label' => $rowLabel($row),
                        'reason' => 'Droits insuffisants sur cet enregistrement.',
                    ];

                    continue;
                }

                $failureReason = $handler($row);

                if ($failureReason !== null) {
                    $refusedRows[] = [
                        'id' => $row->getAttribute($keyName),
                        'label' => $rowLabel($row),
                        'reason' => $failureReason,
                    ];

                    continue;
                }

                $succeeded++;
            }
        }

        $refused = count($refusedRows);

        return [
            'action' => $action,
            'total' => $succeeded + $refused,
            'succeeded' => $succeeded,
            'refused' => $refused,
            'refused_rows' => $refusedRows,
        ];
    }

    /**
     * @return list<int>
     */
    private static function validateIdList(mixed $raw, string $field, bool $allowEmpty): array
    {
        if (! is_array($raw)) {
            throw new InvalidDataTableQuery([
                $field => 'La liste des identifiants est invalide.',
            ]);
        }

        if (! $allowEmpty && $raw === []) {
            throw new InvalidDataTableQuery([
                $field => 'Veuillez sélectionner au moins une ligne.',
            ]);
        }

        $ids = [];

        foreach ($raw as $value) {
            if (! is_scalar($value) || ! ctype_digit((string) $value) || (int) $value < 1) {
                throw new InvalidDataTableQuery([
                    $field => 'Identifiant de ligne invalide.',
                ]);
            }
            $ids[] = (int) $value;
        }

        return array_values(array_unique($ids));
    }
}
