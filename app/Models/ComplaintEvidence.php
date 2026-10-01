<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An uploaded file attached to a case, counter-statement, case update or reformation record. */
class ComplaintEvidence extends Model
{
    protected $table = 'complaint_evidence';
    protected $primaryKey = 'evidence_id';
    protected $guarded = [];
    public $timestamps = false;

    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'complaint_id', 'complaint_id');
    }
}
