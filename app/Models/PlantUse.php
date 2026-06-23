<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantUse extends Model
{
    protected $fillable = [
        'plant_id',
        'medicinal_use',
        'part_used',
        'preparation',
        'direction',
    ];

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }
}
