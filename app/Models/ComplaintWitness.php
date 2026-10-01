<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A witness recorded on a case. */
class ComplaintWitness extends Model
{
    protected $table = 'complaint_witnesses';
    protected $primaryKey = 'witness_id';
    protected $guarded = [];
    public $timestamps = false;

    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'complaint_id', 'complaint_id');
    }
}
