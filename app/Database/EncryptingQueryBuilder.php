<?php

namespace App\Database;

use App\Support\FieldEncryption;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Log;
use LogicException;

/**
 * Query builder that encrypts the columns FieldEncryption registers for the
 * table being written. Covers DB::table(), Eloquent saves and the
 * QueriesRows helpers; raw DB::update()/DB::insert() SQL is not covered.
 */
class EncryptingQueryBuilder extends Builder
{
    public function insert(array $values)
    {
        return parent::insert($this->protectRows($values));
    }

    public function insertOrIgnore(array $values)
    {
        return parent::insertOrIgnore($this->protectRows($values));
    }

    public function insertGetId(array $values, $sequence = null)
    {
        return parent::insertGetId($this->protect($values), $sequence);
    }

    public function update(array $values)
    {
        $this->guardEncryptedColumns();

        return parent::update($this->protect($values));
    }

    public function upsert(array $values, array|string $uniqueBy, ?array $update = null)
    {
        return parent::upsert($this->protectRows($values), $uniqueBy, $update);
    }

    public function exists()
    {
        $this->guardEncryptedColumns();

        return parent::exists();
    }

    public function delete($id = null)
    {
        $this->guardEncryptedColumns();

        return parent::delete($id);
    }

    protected function runSelect()
    {
        $this->guardEncryptedColumns();

        return parent::runSelect();
    }

    /**
     * SQL cannot compare or sort ciphertext: where('email', 'x') or
     * orderBy('full_name') on an encrypted column silently matches nothing or
     * sorts at random. Such queries fail loudly in local/testing and are logged
     * in production (column names only, never values). NULL and '' checks are
     * fine because those values are stored unencrypted.
     */
    private function guardEncryptedColumns(): void
    {
        if (!is_string($this->from)) return;
        $encrypted = FieldEncryption::columns($this->from);
        if (!$encrypted) return;

        $alias = preg_split('/\s+(?:as\s+)?/i', trim(str_replace('`', '', $this->from)))[1] ?? null;
        $isEncrypted = function ($column) use ($encrypted, $alias): bool {
            if (!is_string($column)) return false;
            $parts = explode('.', str_replace('`', '', $column));
            if (count($parts) === 2 && !in_array($parts[0], array_filter([FieldEncryption::baseTable($this->from), $alias]), true)) return false;

            return in_array(end($parts), $encrypted, true);
        };

        $offending = [];
        foreach ($this->wheres as $where) {
            $type = $where['type'] ?? '';
            if ($type === 'Basic' && $isEncrypted($where['column'] ?? null) && is_string($where['value'] ?? null) && $where['value'] !== '') {
                $offending[] = $where['column'];
            } elseif (in_array($type, ['In', 'NotIn'], true) && $isEncrypted($where['column'] ?? null)) {
                $offending[] = $where['column'];
            }
        }
        foreach ((array) $this->orders as $order) {
            if ($isEncrypted($order['column'] ?? null)) $offending[] = $order['column'];
        }
        if (!$offending) return;

        $message = 'Query compares or sorts encrypted column(s) ' . implode(', ', array_unique($offending))
            . ' on ' . FieldEncryption::baseTable($this->from) . '; compare the decrypted values in PHP instead.';
        if (app()->environment(['local', 'testing'])) {
            throw new LogicException($message);
        }
        Log::warning('DARIS: ' . $message);
    }

    private function protect(array $values): array
    {
        return is_string($this->from) ? FieldEncryption::protectRow($this->from, $values) : $values;
    }

    /** insert() accepts one row or a list of rows. */
    private function protectRows(array $values): array
    {
        if ($values === [] || !is_array(reset($values))) {
            return $this->protect($values);
        }

        return array_map(fn ($row) => is_array($row) ? $this->protect($row) : $row, $values);
    }
}
