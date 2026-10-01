<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One entry in a case's activity timeline. */
class CaseHistory extends Model
{
    protected $table = 'case_history';
    protected $primaryKey = 'history_id';
    protected $guarded = [];
    public $timestamps = false;

    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'complaint_id', 'complaint_id');
    }
}
