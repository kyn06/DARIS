<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LegacyCaseDraft extends Model
{
    protected $table = 'legacy_case_drafts';
    protected $primaryKey = 'draft_id';
    protected $guarded = [];
    protected $casts = ['payload' => 'array', 'version' => 'integer'];

    public static function forAccount(int $accountId): ?array
    {
        $row = static::query()->where('account_id', $accountId)->first(['draft_id', 'payload', 'version', 'updated_at']);
        if (!$row) return null;
        $result = $row->toArray();
        $result['data'] = $result['payload'] ?? [];
        return $result;
    }

    public static function saveVersioned(int $accountId, array $payload, int $expectedVersion): array
    {
        return DB::transaction(function () use ($accountId, $payload, $expectedVersion) {
            $draft = static::query()->where('account_id', $accountId)->lockForUpdate()->first();
            if (!$draft && $expectedVersion !== 0) return ['status' => 'conflict', 'draft' => null];
            if ($draft && (int) $draft->version !== $expectedVersion) return ['status' => 'conflict', 'draft' => static::forAccount($accountId)];
            if (!$draft) static::query()->create(['account_id' => $accountId, 'payload' => $payload, 'version' => 1]);
            else { $draft->payload = $payload; $draft->version++; $draft->save(); }
            return ['status' => 'saved', 'draft' => static::forAccount($accountId)];
        });
    }

    public static function deleteForAccount(int $accountId): void
    {
        static::query()->where('account_id', $accountId)->delete();
    }
}
