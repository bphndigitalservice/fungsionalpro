<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class RegDepartmentEchelon1 extends Model
{
    use HasFactory;

    protected $guarded = ['id'];


    public $timestamps = false;

    public function department(): BelongsTo
    {
        return $this->belongsTo(RegDepartment::class, 'department_id', 'id');
    }

    public function access(): MorphMany
    {
        return $this->morphMany(VerifierAccess::class, 'entity');
    }
}
