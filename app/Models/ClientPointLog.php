<?php

namespace App\Models;

use App\Models\Concern\BelongsToClient;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientPointLog extends Model
{
    use HasFactory;
    use BelongsToClient;

    protected $guarded = ['id'];


    public function submission(): BelongsTo
    {
        return $this->belongsTo(ClientPointSubmission::class, 'client_point_submissions_id', 'id');
    }
}
