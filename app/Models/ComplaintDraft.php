<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use App\Support\FieldEncryption;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** One in-progress complaint form per student (autosaved, optimistic versioning). */
class ComplaintDraft extends Model
{
    use QueriesRows;

    protected $table = 'complaint_drafts';
    protected $primaryKey = 'draft_id';
    protected $guarded = [];

    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_id', 'account_id');
    }

    /** The table is created by migration; kept for callers of the original API. */
    public static function ensureTable(): bool
    {
        return true;
    }

    public static function forAccount($accountId): ?array
    {
        $row = static::selectRow('SELECT draft_id, payload, version, updated_at FROM complaint_drafts WHERE account_id = ? LIMIT 1', [(int) $accountId]);
        if (!$row) return null;
        $decoded = json_decode($row['payload'], true);
        $row['payload'] = is_array($decoded) ? $decoded : [];
        return $row;
    }

    public static function saveVersioned($accountId, $submissionToken, array $payload, $expectedVersion): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || strlen($json) > 524288) return ['status' => 'invalid'];

        $current = self::forAccount($accountId);
        if (!$current) {
            if ((int) $expectedVersion !== 0) return ['status' => 'conflict', 'draft' => null];
            try {
                DB::table('complaint_drafts')->insert([
                    'account_id' => (int) $accountId, 'submission_token' => $submissionToken, 'payload' => $json, 'version' => 1,
                ]);
            } catch (QueryException $exception) {
                return ['status' => ($exception->errorInfo[1] ?? null) === 1062 ? 'conflict' : 'error'];
            }
        } else {
            $affected = DB::update('UPDATE complaint_drafts SET submission_token = ?, payload = ?, version = version + 1, updated_at = NOW() WHERE account_id = ? AND version = ?',
                [$submissionToken, FieldEncryption::protect($json), (int) $accountId, (int) $expectedVersion]);
            if ($affected !== 1) return ['status' => 'conflict', 'draft' => self::forAccount($accountId)];
        }

        return ['status' => 'saved', 'draft' => self::forAccount($accountId)];
    }

    public static function deleteForAccount($accountId): bool
    {
        DB::table('complaint_drafts')->where('account_id', (int) $accountId)->delete();
        return true;
    }
}
