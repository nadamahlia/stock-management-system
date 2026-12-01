<?php

namespace App\DataTable;

use Illuminate\Contracts\Database\Query\Builder as QueryBuilderContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Validates and applies whitelisted DataTable filters, sorting and pagination.
 * No user-provided column, operator or sort direction ever reaches raw SQL.
 */
final class QueryFilter
{
    public const TEXT_OPERATORS = ['contains', 'not_contains', 'starts_with', 'ends_with', 'is_null', 'not_null'];

    public const NUMERIC_OPERATORS = ['eq', 'neq', 'gt', 'lt', 'gte', 'lte', 'is_null', 'not_null'];

    public const DATE_OPERATORS = ['eq', 'neq', 'gt', 'lt', 'gte', 'lte', 'is_null', 'not_null'];

    public const BOOLEAN_OPERATORS = ['eq', 'is_null', 'not_null'];

    public const VALUELESS_OPERATORS = ['is_null', 'not_null'];

    /** Backward-compatible operator names used by the previous filter implementation. */
    public const OPERATOR_ALIASES = [
        'equals' => 'eq',
        'not_equals' => 'neq',
        'is_not_null' => 'not_null',
    ];

    private const COMPARISON_SQL = [
        'eq' => '=',
        'neq' => '<>',
        'gt' => '>',
        'lt' => '<',
        'gte' => '>=',
        'lte' => '<=',
    ];

    public function __construct(private readonly DataTableResource $resource) {}

    /**
     * @return list<string>
     */
    public static function operatorsFor(string $type): array
    {
        return match ($type) {
            Column::TEXT => self::TEXT_OPERATORS,
            Column::NUMERIC => self::NUMERIC_OPERATORS,
            Column::DATE => self::DATE_OPERATORS,
            Column::BOOLEAN => self::BOOLEAN_OPERATORS,
            default => [],
        };
    }

    /**
     * Parse and validate the request. Throws InvalidDataTableQuery (HTTP 422) on any invalid value.
     */
    public function parse(Request $request): DataTableState
    {
        $errors = [];

        // ── Filters ──
        $rawFilters = $request->input('filters', []);

        if (is_string($rawFilters)) {
            $decoded = json_decode($rawFilters, true);
            $rawFilters = is_array($decoded) ? $decoded : ($rawFilters === '' ? [] : null);
        }

        if (! is_array($rawFilters)) {
            $errors['filters'] = 'Le format des filtres est invalide.';
            $rawFilters = [];
        }

        $filters = [];

        foreach (array_values($rawFilters) as $index => $filter) {
            if (! is_array($filter)) {
                $errors["filters.{$index}"] = 'Filtre invalide.';

                continue;
            }

            $columnKey = $filter['column'] ?? null;
            $operator = $filter['operator'] ?? null;
            $value = $filter['value'] ?? null;

            $column = is_string($columnKey) ? $this->resource->column($columnKey) : null;

            if ($column === null || ! $column->filterable) {
                $errors["filters.{$index}.column"] = 'Colonne de filtre non autorisée.';

                continue;
            }

            $operator = is_string($operator) ? (self::OPERATOR_ALIASES[$operator] ?? $operator) : null;

            if ($operator === null || ! in_array($operator, self::operatorsFor($column->type), true)) {
                $errors["filters.{$index}.operator"] = "Opérateur non autorisé pour la colonne « {$column->label} ».";

                continue;
            }

            if (in_array($operator, self::VALUELESS_OPERATORS, true)) {
                $filters[] = ['column' => $column->key, 'operator' => $operator, 'value' => null];

                continue;
            }

            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            if (! is_scalar($value) || trim((string) $value) === '') {
                // Incomplete filter (operator chosen, value not typed yet): ignored.
                continue;
            }

            $value = trim((string) $value);

            $valueError = $this->validateValue($column, $value);

            if ($valueError !== null) {
                $errors["filters.{$index}.value"] = $valueError;

                continue;
            }

            $filters[] = ['column' => $column->key, 'operator' => $operator, 'value' => $value];
        }

        // ── Sort ──
        $sort = $request->input('sort');
        $direction = strtolower((string) $request->input('direction', 'asc'));

        if ($sort === null || $sort === '' || $sort === 'latest') {
            $sort = null;
        } elseif (is_string($sort) && isset($this->resource->legacySorts()[$sort])) {
            [$sort, $direction] = $this->resource->legacySorts()[$sort];
        } elseif (! is_string($sort) || ($this->resource->column($sort)?->sortable ?? false) === false) {
            $errors['sort'] = 'Colonne de tri non autorisée.';
            $sort = null;
        }

        if (! in_array($direction, ['asc', 'desc'], true)) {
            $errors['direction'] = 'Le sens du tri doit être asc ou desc.';
            $direction = 'asc';
        }

        // ── Pagination ──
        $allowedPerPage = config('datatable.per_page_options', [10, 25, 50, 100]);
        $perPage = (int) config('datatable.default_per_page', 25);

        if ($request->filled('per_page')) {
            $rawPerPage = $request->input('per_page');

            if (! is_numeric($rawPerPage) || ! in_array((int) $rawPerPage, $allowedPerPage, true) || (string) (int) $rawPerPage !== (string) $rawPerPage) {
                $errors['per_page'] = 'Le nombre de lignes par page doit être : '.implode(', ', $allowedPerPage).'.';
            } else {
                $perPage = (int) $rawPerPage;
            }
        }

        $page = 1;

        if ($request->filled('page')) {
            $rawPage = $request->input('page');

            if (! is_scalar($rawPage) || ! ctype_digit((string) $rawPage) || (int) $rawPage < 1) {
                $errors['page'] = 'Le numéro de page doit être un entier positif.';
            } else {
                $page = (int) $rawPage;
            }
        }

        if ($errors !== []) {
            throw new InvalidDataTableQuery($errors);
        }

        return new DataTableState($filters, $sort, $direction, $perPage, $page);
    }

    /**
     * Apply validated filters. All filters are combined with AND (across and within columns).
     *
     * @param  list<array{column: string, operator: string, value: string|null}>  $filters
     */
    public function applyFilters(Builder $query, array $filters): void
    {
        foreach ($filters as $filter) {
            $column = $this->resource->column($filter['column']);

            if ($column === null) {
                continue;
            }

            if ($column->relation !== null) {
                $this->applyRelationFilter($query, $column, $filter['operator'], $filter['value']);

                continue;
            }

            $this->applyCondition($query, $column->sqlExpression($query), $column->type, $filter['operator'], $filter['value']);
        }
    }

    public function applySort(Builder $query, ?string $sort, string $direction): void
    {
        $column = $sort !== null ? $this->resource->column($sort) : null;

        if ($column === null || ! $column->sortable) {
            $this->resource->defaultSort($query);

            return;
        }

        $direction = $direction === 'desc' ? 'desc' : 'asc';

        $query->orderByRaw("{$column->sqlExpression($query)} {$direction} nulls last")
            ->orderByDesc($query->getModel()->getQualifiedKeyName());
    }

    /**
     * Case-insensitive LIKE portable across PostgreSQL (ilike) and SQLite (like),
     * with user wildcards (% and _) escaped.
     */
    public static function applyLike(
        QueryBuilderContract|Builder $query,
        string $expression,
        string $value,
        string $mode = 'contains',
        bool $negate = false,
        string $boolean = 'and',
    ): void {
        $driver = $query->getConnection()->getDriverName();
        $operator = $driver === 'pgsql' ? 'ilike' : 'like';
        $operator = $negate ? "not {$operator}" : $operator;

        $escaped = self::escapeLike($value);

        $pattern = match ($mode) {
            'starts_with' => "{$escaped}%",
            'ends_with' => "%{$escaped}",
            default => "%{$escaped}%",
        };

        if ($driver === 'sqlite') {
            $pdo = $query->getConnection()->getPdo();

            if (method_exists($pdo, 'sqliteCreateFunction')) {
                $pdo->sqliteCreateFunction(
                    'dt_lower',
                    static fn (?string $v): ?string => $v === null ? null : mb_strtolower($v, 'UTF-8'),
                    1,
                );
                $not = $negate ? 'not ' : '';
                $query->whereRaw(
                    "dt_lower(cast({$expression} as text)) {$not}like ? escape '\\'",
                    [mb_strtolower($pattern, 'UTF-8')],
                    $boolean,
                );

                return;
            }
        }

        $query->whereRaw("{$expression} {$operator} ? escape '\\'", [$pattern], $boolean);
    }

    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    private function validateValue(Column $column, string $value): ?string
    {
        return match ($column->type) {
            Column::NUMERIC => is_numeric($value) ? null : "La valeur de « {$column->label} » doit être numérique.",
            Column::BOOLEAN => in_array(strtolower($value), ['1', '0', 'true', 'false'], true) ? null : "La valeur de « {$column->label} » doit être oui ou non.",
            Column::DATE => $this->isValidDate($value) ? null : "La valeur de « {$column->label} » doit être une date (AAAA-MM-JJ).",
            default => mb_strlen($value) > 255 ? 'La valeur de filtre est trop longue.' : null,
        };
    }

    private function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function applyRelationFilter(Builder $query, Column $column, string $operator, ?string $value): void
    {
        $relation = (string) $column->relation;

        // "Empty" / "does not contain" also match rows without any related record.
        if (in_array($operator, ['is_null', 'not_contains'], true)) {
            $query->where(function (Builder $outer) use ($relation, $column, $operator, $value) {
                $outer->doesntHave($relation)
                    ->orWhereHas($relation, function (Builder $related) use ($column, $operator, $value) {
                        $this->applyCondition($related, $column->relatedSqlExpression($related), $column->type, $operator, $value);
                    });
            });

            return;
        }

        $query->whereHas($relation, function (Builder $related) use ($column, $operator, $value) {
            $this->applyCondition($related, $column->relatedSqlExpression($related), $column->type, $operator, $value);
        });
    }

    private function applyCondition(Builder $query, string $expression, string $type, string $operator, ?string $value): void
    {
        if ($operator === 'is_null') {
            $query->whereNull(DB::raw($expression));

            return;
        }

        if ($operator === 'not_null') {
            $query->whereNotNull(DB::raw($expression));

            return;
        }

        $value = (string) $value;

        if ($type === Column::TEXT) {
            if ($operator === 'contains') {
                $words = preg_split('/\s+/u', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: [$value];
                foreach ($words as $word) {
                    self::applyLike($query, $expression, $word);
                }

                return;
            }

            match ($operator) {
                'starts_with' => self::applyLike($query, $expression, $value, 'starts_with'),
                'ends_with' => self::applyLike($query, $expression, $value, 'ends_with'),
                'not_contains' => $query->where(function (Builder $q) use ($expression, $value) {
                    $q->whereNull(DB::raw($expression));
                    self::applyLike($q, $expression, $value, negate: true, boolean: 'or');
                }),
            };

            return;
        }

        $sqlOperator = self::COMPARISON_SQL[$operator];

        match ($type) {
            Column::NUMERIC => $query->whereRaw("{$expression} {$sqlOperator} cast(? as numeric)", [$value]),
            Column::DATE => $query->whereDate(DB::raw($expression), $sqlOperator, $value),
            Column::BOOLEAN => $query->where(DB::raw($expression), '=', in_array(strtolower($value), ['1', 'true'], true)),
        };
    }
}
