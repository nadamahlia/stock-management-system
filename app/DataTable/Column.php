<?php

namespace App\DataTable;

use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Whitelisted, typed column declaration for a DataTable resource.
 */
final class Column
{
    public const TEXT = 'text';

    public const NUMERIC = 'numeric';

    public const BOOLEAN = 'boolean';

    public const DATE = 'date';

    public const AGGREGATES = ['sum', 'count', 'avg', 'min', 'max'];

    public ?string $attribute = null;

    public ?string $expression = null;

    public ?string $relation = null;

    public ?string $relationColumn = null;

    public bool $sortable = true;

    public bool $filterable = true;

    public bool $exportable = true;

    public bool $hiddenByDefault = false;

    public string $align = 'left';

    /** @var list<string> */
    public array $aggregates = [];

    private function __construct(
        public readonly string $key,
        public readonly string $type,
        public readonly string $label,
    ) {
        if (! preg_match('/^[a-z][a-z0-9_]*$/', $key)) {
            throw new InvalidArgumentException("Invalid DataTable column key [{$key}].");
        }

        if (! in_array($type, [self::TEXT, self::NUMERIC, self::BOOLEAN, self::DATE], true)) {
            throw new InvalidArgumentException("Invalid DataTable column type [{$type}].");
        }

        if ($type === self::NUMERIC) {
            $this->align = 'right';
        }
    }

    public static function text(string $key, string $label): self
    {
        return new self($key, self::TEXT, $label);
    }

    public static function numeric(string $key, string $label): self
    {
        return new self($key, self::NUMERIC, $label);
    }

    public static function boolean(string $key, string $label): self
    {
        return new self($key, self::BOOLEAN, $label);
    }

    public static function date(string $key, string $label): self
    {
        return new self($key, self::DATE, $label);
    }

    /** Map the column to a different model attribute. */
    public function attribute(string $attribute): self
    {
        $this->attribute = $attribute;

        return $this;
    }

    /** Developer-defined raw SQL expression (never user input). */
    public function expression(string $expression): self
    {
        $this->expression = $expression;

        return $this;
    }

    /** Filter through a related model column (whereHas). Relation columns are not sortable. */
    public function relation(string $relation, string $column): self
    {
        $this->relation = $relation;
        $this->relationColumn = $column;
        $this->sortable = false;

        return $this;
    }

    public function sortable(bool $sortable = true): self
    {
        $this->sortable = $sortable;

        return $this;
    }

    public function filterable(bool $filterable = true): self
    {
        $this->filterable = $filterable;

        return $this;
    }

    public function exportable(bool $exportable = true): self
    {
        $this->exportable = $exportable;

        return $this;
    }

    public function hiddenByDefault(bool $hidden = true): self
    {
        $this->hiddenByDefault = $hidden;

        return $this;
    }

    public function align(string $align): self
    {
        $this->align = in_array($align, ['left', 'center', 'right'], true) ? $align : 'left';

        return $this;
    }

    /**
     * @param  list<string>  $aggregates
     */
    public function aggregates(array $aggregates): self
    {
        foreach ($aggregates as $aggregate) {
            if (! in_array($aggregate, self::AGGREGATES, true)) {
                throw new InvalidArgumentException("Invalid aggregate [{$aggregate}].");
            }
        }

        if ($this->relation !== null && $aggregates !== []) {
            throw new InvalidArgumentException('Aggregates are not supported on relation columns.');
        }

        $this->aggregates = array_values($aggregates);

        return $this;
    }

    /**
     * SQL expression for this column on the given (non-relation) query.
     */
    public function sqlExpression(Builder $query): string
    {
        if ($this->expression !== null) {
            return $this->expression;
        }

        return $query->getQuery()->getGrammar()->wrap(
            $query->getModel()->qualifyColumn($this->attribute ?? $this->key)
        );
    }

    /**
     * SQL expression for the related column inside a whereHas() sub-query.
     */
    public function relatedSqlExpression(Builder $relatedQuery): string
    {
        return $relatedQuery->getQuery()->getGrammar()->wrap(
            $relatedQuery->getModel()->qualifyColumn((string) $this->relationColumn)
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'type' => $this->type,
            'sortable' => $this->sortable,
            'filterable' => $this->filterable,
            'exportable' => $this->exportable,
            'hidden' => $this->hiddenByDefault,
            'align' => $this->align,
            'aggregates' => $this->aggregates,
            'operators' => QueryFilter::operatorsFor($this->type),
        ];
    }
}
