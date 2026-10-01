<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Row-oriented query helpers shared by the DARIS models.
 *
 * The case-management screens work with plain associative arrays (exactly as
 * the original system did), so these helpers run parameter-bound SQL through
 * Laravel's connection and hand back arrays instead of stdClass rows.
 */
trait QueriesRows
{
    protected static function selectRows(string $sql, array $bindings = []): array
    {
        return array_map(static fn ($row) => (array) $row, DB::select($sql, array_values($bindings)));
    }

    protected static function selectRow(string $sql, array $bindings = []): ?array
    {
        $row = DB::selectOne($sql, array_values($bindings));

        return $row === null ? null : (array) $row;
    }

    protected static function selectValue(string $sql, array $bindings = [], $default = null)
    {
        $row = static::selectRow($sql, $bindings);

        return $row ? (reset($row) ?? $default) : $default;
    }

    protected static function insertRow(string $table, array $data): int
    {
        return (int) DB::table($table)->insertGetId($data);
    }

    protected static function tableName(): string
    {
        return (new static())->getTable();
    }

    protected static function keyName(): string
    {
        return (new static())->getKeyName();
    }

    public static function findRow($id): ?array
    {
        $row = DB::table(static::tableName())->where(static::keyName(), (int) $id)->first();

        return $row === null ? null : (array) $row;
    }

    public static function allRows(): ?array
    {
        $rows = DB::table(static::tableName())->get()->map(static fn ($row) => (array) $row)->all();

        return $rows ?: null;
    }

    public static function createRow(array $data): ?array
    {
        return static::findRow(static::insertRow(static::tableName(), $data));
    }

    public static function updateById($id, array $data): ?array
    {
        DB::table(static::tableName())->where(static::keyName(), $id)->update($data);

        return static::findRow($id);
    }

    public static function deleteById($id): bool
    {
        DB::table(static::tableName())->where(static::keyName(), $id)->delete();

        return true;
    }

    public static function countAll(): int
    {
        return (int) DB::table(static::tableName())->count();
    }

    public static function countNew($startDate, $endDate): int
    {
        return (int) DB::table(static::tableName())->whereBetween('created_at', [$startDate, $endDate])->count();
    }

    public static function countByStatus($status): int
    {
        return (int) DB::table(static::tableName())->where('status', $status)->count();
    }
}
