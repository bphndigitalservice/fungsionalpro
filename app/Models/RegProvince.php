<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class RegProvince extends Model
{
    protected $fillable = ['id', 'name'];

    use HasFactory;

    public $timestamps = false;

    public function regencies(): HasMany
    {
        return $this->hasMany(RegRegency::class, 'province_id', 'id');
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
        return $this->hasMany(RegProvinceEchelon1::class);
    }

    public function access(): MorphMany
    {
        return $this->morphMany(VerifierAccess::class, 'entity');
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'reg_province_id', 'id');
    }
}
