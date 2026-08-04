<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    public const KIND_NORMAL = 'normal';

    public const KIND_FEATURED = 'featured';

    public const KIND_DAY_USE = 'day_use';

    protected $fillable = [
        'name',
        'slug',
        'kind',
        'image',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'name' => 'array',
        'description' => 'array',
    ];

    public function packages()
    {
        return $this->hasMany(Package::class);
    }

    /**
     * Scope for categories visible on the public site.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for real, filterable destination categories (excludes the
     * "featured"/"day use" pseudo-category tiles used in the homepage slider).
     */
    public function scopeNormal($query)
    {
        return $query->where('kind', self::KIND_NORMAL);
    }
}
