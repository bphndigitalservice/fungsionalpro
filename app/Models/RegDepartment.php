<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class RegDepartment extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public $timestamps = false;

    public function echelon1s(): HasMany
    {
        return $this->hasMany(RegDepartmentEchelon1::class, 'department_id', 'id');
    }

    public function agency(): MorphMany
    {
        return $this->morphMany(Client::class, 'agency');
    }

    public function masterJfs(): MorphMany
    {
        return $this->morphMany(MasterJf::class, 'agency');
    }

    public function access(): MorphMany
    {
        return $this->morphMany(VerifierAccess::class, 'entity');
    }
}
