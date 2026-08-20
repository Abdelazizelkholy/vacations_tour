<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PastTrip extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'destination',
        'trip_date',
        'participants_count',
        'image',
        'gallery',
        'story',
        'tag',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'destination' => 'array',
        'trip_date' => 'date',
        'gallery' => 'array',
        'story' => 'array',
        'tag' => 'array',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Break the (often loosely-formatted) story text into display blocks.
     * See the text_segments() helper for the parsing rules.
     */
    public function storySegments(): array
    {
        return text_segments($this->story);
    }
}
