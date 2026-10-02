<?php

namespace App\Models;

use App\Helpers\EvidenceLinks;
use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A web link recorded as an evidence reference on a complaint
 * (complaint_evidence_links). Links are shown wherever the complaint's
 * evidence files are shown, to the same people.
 */
class EvidenceLink extends Model
{
    use QueriesRows;

    protected $table = 'complaint_evidence_links';
    protected $primaryKey = 'link_id';
    protected $guarded = [];
    public $timestamps = false;

    private static ?bool $available = null;

    /** False until the migration has run, so pages keep working without the table. */
    public static function available(): bool
    {
        return self::$available ??= Schema::hasTable('complaint_evidence_links');
    }

    public static function forComplaint($complaintId): array
    {
        if (!self::available()) return [];

        return static::selectRows('SELECT * FROM complaint_evidence_links WHERE complaint_id = ? ORDER BY added_at, link_id', [(int) $complaintId]);
    }

    /** Adds links not already recorded on the complaint (call inside the caller's transaction). */
    public static function addMany($complaintId, array $urls, $accountId = null): void
    {
        if (!$urls) return;
        $existing = array_map('strtolower', array_column(self::forComplaint($complaintId), 'url'));
        $now = now()->format('Y-m-d H:i:s');
        foreach ($urls as $url) {
            if (in_array(strtolower($url), $existing, true)) continue;
            DB::table('complaint_evidence_links')->insert([
                'complaint_id' => (int) $complaintId,
                'url' => $url,
                'host' => EvidenceLinks::host($url),
                'added_by_account_id' => $accountId ? (int) $accountId : null,
                'added_at' => $now,
            ]);
            $existing[] = strtolower($url);
        }
    }

    /** Removes the given links of this complaint only; returns how many were removed. */
    public static function removeMany($complaintId, array $linkIds): int
    {
        $linkIds = array_values(array_filter(array_map('intval', $linkIds)));
        if (!$linkIds || !self::available()) return 0;

        return DB::table('complaint_evidence_links')->where('complaint_id', (int) $complaintId)->whereIn('link_id', $linkIds)->delete();
    }
}
