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
        'completed_dates',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'duration_days' => 'integer',
        'completed_dates' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getEndDateAttribute()
    {
        return $this->start_date->copy()->addDays(max(0, $this->duration_days - 1));
    }

    public function getIsActiveAttribute()
    {
        $today = now()->toDateString();
        return $this->start_date->toDateString() <= $today && $this->getEndDateAttribute()->toDateString() >= $today;
    }
}
