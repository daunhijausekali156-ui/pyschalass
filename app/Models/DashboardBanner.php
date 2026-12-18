<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DashboardBanner extends Model
{
    protected $fillable = [
        'image_path',
        'crop_x',
        'crop_y',
        'crop_zoom',
        'title',
        'caption',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
        'crop_x'     => 'float',
        'crop_y'     => 'float',
        'crop_zoom'  => 'float',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image_path) {
            return null;
        }
        // image_path stores full Cloudinary URL
        return $this->image_path;
    }
}
