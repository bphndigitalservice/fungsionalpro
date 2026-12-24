<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientPointSubmissionFile extends Model
{
    use HasFactory;

    protected $guarded = ['id'];


    public function submission(): BelongsTo
    {
        return $this->belongsTo(ClientPointSubmission::class, 'client_point_submission_id', 'id');
    }
}
