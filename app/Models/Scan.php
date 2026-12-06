<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Scan extends Model
{
    protected $fillable = [
        'user_id',
        'plant_id',
        'scanned_name',
        'scientific_name',
        'confidence',
        'image_path',
        'medicinal_use',
        'found_in_database',
        'scan_data',
    ];

    protected $appends = ['image_url'];

    protected $casts = [
        'confidence' => 'float',
        'found_in_database' => 'boolean',
        'scan_data' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image_path) {
            return null;
        }

        if (filter_var($this->image_path, FILTER_VALIDATE_URL)) {
            return $this->image_path;
        }

        if (strpos($this->image_path, 'images/') === 0) {
            $publicPath = public_path($this->image_path);
            return file_exists($publicPath) ? asset($this->image_path) : null;
        }

        $privateDisk = config('filesystems.private_disk', 'local');
        if (Storage::disk($privateDisk)->exists($this->image_path) || Storage::disk('public')->exists($this->image_path)) {
            return url('/scan-images/' . $this->id);
        }

        $publicPath = public_path($this->image_path);
        return file_exists($publicPath) ? asset($this->image_path) : null;
    }
}
