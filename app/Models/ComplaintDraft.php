<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ComplaintDraft extends Model
{
    protected $table = 'complaint_drafts';
    protected $primaryKey = 'draft_id';
    protected $guarded = [];
    protected $casts = ['payload' => 'array', 'version' => 'integer'];

    public static function forAccount($accountId): ?array
    {
        $row = static::query()->where('account_id', $accountId)->first(['draft_id', 'payload', 'version', 'updated_at']);
        return $row?->toArray();
    }

    public static function saveVersioned($accountId, $submissionToken, array $payload, $expectedVersion): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || strlen($json) > 524288) return ['status' => 'invalid'];

        return DB::transaction(function () use ($accountId, $submissionToken, $payload, $json, $expectedVersion) {
            $draft = static::query()->where('account_id', $accountId)->lockForUpdate()->first();
            if (!$draft && (int) $expectedVersion !== 0) return ['status' => 'conflict', 'draft' => null];
            if ($draft && (int) $draft->version !== (int) $expectedVersion) return ['status' => 'conflict', 'draft' => static::forAccount($accountId)];

            if (!$draft) {
                static::query()->create(['account_id' => $accountId, 'submission_token' => $submissionToken, 'payload' => $payload, 'version' => 1]);
            } else {
                $draft->submission_token = $submissionToken;
                $draft->payload = $payload;
                $draft->version++;
                $draft->save();
            }
            return ['status' => 'saved', 'draft' => static::forAccount($accountId)];
        });
    }

    public static function deleteForAccount($accountId): bool
    {
        return static::query()->where('account_id', $accountId)->delete() >= 0;
    }
}
