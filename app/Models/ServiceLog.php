<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceLog extends Model
{
    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }
}
