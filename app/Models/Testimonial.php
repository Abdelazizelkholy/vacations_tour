<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use HasFactory;

    public const CATEGORY_HOTEL = 'hotel';

    public const CATEGORY_GROUP_TRIP = 'group_trip';

    protected $fillable = [
        'name',
        'photo',
        'video',
        'review',
        'rating',
        'category',
        'source_url',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'review' => 'array',
        'rating' => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
