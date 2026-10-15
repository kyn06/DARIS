<?php

namespace App\Database;

use App\Support\FieldEncryption;
use Generator;

/**
 * Connection behaviour for field encryption (see App\Support\FieldEncryption):
 * every SELECT result is decrypted before it reaches application code, and
 * every query builder encrypts the registered columns it writes.
 */
trait DecryptsResults
{
    public function select($query, $bindings = [], $useReadPdo = true)
    {
        $rows = parent::select($query, $bindings, $useReadPdo);
        if (!FieldEncryption::decryptsReads()) return $rows;
        foreach ($rows as $index => $row) {
            $rows[$index] = FieldEncryption::decryptRow($row);
        }

        return $rows;
    }

    public function cursor($query, $bindings = [], $useReadPdo = true): Generator
    {
        foreach (parent::cursor($query, $bindings, $useReadPdo) as $row) {
            yield FieldEncryption::decryptsReads() ? FieldEncryption::decryptRow($row) : $row;
        }
    }

    public function query()
    {
        return new EncryptingQueryBuilder($this, $this->getQueryGrammar(), $this->getPostProcessor());
    }
}
