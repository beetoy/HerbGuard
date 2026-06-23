<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Intake extends Model
{
    protected $fillable = [
        'user_id',
        'herb_name',
        'medicinal_use',
        'start_date',
        'duration_days',
        'frequency',
        'preparation',
        'direction',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'duration_days' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getEndDateAttribute()
    {
        return $this->start_date->addDays($this->duration_days);
    }

    public function getIsActiveAttribute()
    {
        $today = now()->toDateString();
        return $this->start_date->toDateString() <= $today && $this->getEndDateAttribute()->toDateString() >= $today;
    }
}
