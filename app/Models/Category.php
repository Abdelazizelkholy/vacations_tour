<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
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
}
