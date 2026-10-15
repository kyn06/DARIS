<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use App\Support\FieldEncryption;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/** One in-progress "digitize legacy case" form per staff member. */
class LegacyCaseDraft extends Model
{
    use QueriesRows;

    protected $table = 'legacy_case_drafts';
    protected $primaryKey = 'draft_id';
    protected $guarded = [];

    public static function forAccount(int $accountId): ?array
    {
        $row = static::selectRow('SELECT draft_id, payload, version, updated_at FROM legacy_case_drafts WHERE account_id = ? LIMIT 1', [$accountId]);
        if (!$row) return null;
        $row['data'] = json_decode((string) $row['payload'], true) ?: [];
        return $row;
    }

    public static function saveDraft(int $accountId, array $payload, int $expectedVersion): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $existing = self::forAccount($accountId);
        if (!$existing) {
            if ($expectedVersion !== 0) return ['status' => 'conflict', 'draft' => null];
            try {
                DB::table('legacy_case_drafts')->insert(['account_id' => $accountId, 'payload' => $json, 'version' => 1]);
            } catch (Throwable) {
                return ['status' => 'error'];
            }
        } else {
            $affected = DB::update('UPDATE legacy_case_drafts SET payload = ?, version = version + 1, updated_at = NOW() WHERE account_id = ? AND version = ?',
                [FieldEncryption::protect($json), $accountId, $expectedVersion]);
            if ($affected !== 1) return ['status' => 'conflict', 'draft' => self::forAccount($accountId)];
        }

        return ['status' => 'saved', 'draft' => self::forAccount($accountId)];
    }

    public static function deleteForAccount(int $accountId): void
    {
        DB::table('legacy_case_drafts')->where('account_id', $accountId)->delete();
    }
}
