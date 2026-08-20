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
     * Break the (often loosely-formatted) story text into display blocks:
     * paragraphs split first on "---" dividers, then on real line breaks;
     * any line that reads as a "+"-separated list (e.g. a menu) becomes a
     * 'list' block instead of a run-on 'text' sentence.
     */
    public function storySegments(): array
    {
        $text = trim((string) (t($this->story) ?? ''));

        if ($text === '') {
            return [];
        }

        $blocks = [];

        foreach (preg_split('/\s*-{2,}\s*/', $text) as $paragraph) {
            foreach (preg_split('/\r\n|\r|\n/', trim($paragraph)) as $line) {
                $line = trim($line, " \t\n\r\0\x0B-");

                if ($line === '') {
                    continue;
                }

                if (substr_count($line, '+') >= 2) {
                    $items = array_values(array_filter(array_map('trim', explode('+', $line))));
                    $blocks[] = ['type' => 'list', 'items' => $items];
                } else {
                    $blocks[] = ['type' => 'text', 'content' => $line];
                }
            }
        }

        return $blocks;
    }
}
