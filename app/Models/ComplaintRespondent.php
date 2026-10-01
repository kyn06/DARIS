<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A person named as respondent on a case (account_id links a student account). */
class ComplaintRespondent extends Model
{
    protected $table = 'complaint_respondents';
    protected $primaryKey = 'respondent_id';
    protected $guarded = [];
    public $timestamps = false;

    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'complaint_id', 'complaint_id');
    }
}
