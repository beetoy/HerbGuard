<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plant extends Model
{
    protected $fillable = [
        'common_name',
        'scientific_name',
        'family',
        'local_name',
        'habit',
        'regions',
        'provinces',
        'suggested_duration',
        'suggested_frequency',
        'usage_notes',
    ];

    public function uses(): HasMany
    {
        return $this->hasMany(PlantUse::class);
    }
}
