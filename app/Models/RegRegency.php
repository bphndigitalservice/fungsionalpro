<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class RegRegency extends Model
{
    use HasFactory;

    protected $fillable = ['id', 'province_id', 'name'];

    public $timestamps = false;

    public function province(): BelongsTo
    {
        return $this->belongsTo(RegProvince::class, 'province_id', 'id');
    }

    public function agency(): MorphMany
    {
        return $this->morphMany(Client::class, 'agency');
    }

    public function masterJfs(): MorphMany
    {
        return $this->morphMany(MasterJf::class, 'agency');
    }

    public function echelon1s(): HasMany
    {
        return $this->hasMany(RegRegencyEchelon1::class);
    }

    public function access(): MorphMany
    {
        return $this->morphMany(VerifierAccess::class, 'entity');
    }
}
