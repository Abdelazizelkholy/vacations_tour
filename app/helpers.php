<?php

if (! function_exists('t')) {
    /**
     * Resolve a {"ar": "...", "en": "..."} translation array to the current locale's value,
     * falling back to Arabic, then to any other value present. Plain strings pass through unchanged
     * (covers legacy/un-migrated values).
     */
    function t(mixed $value, ?string $locale = null): ?string
    {
        if (! is_array($value)) {
            return $value;
        }

        $locale ??= app()->getLocale();

        return $value[$locale] ?? $value['ar'] ?? (count($value) ? reset($value) : null);
    }
}

if (! function_exists('text_segments')) {
    /**
     * Break loosely-formatted admin-entered text (a translatable {"ar","en"} value,
     * or a plain string) into display blocks: paragraphs split first on "---"
     * dividers, then on real line breaks; any line that reads as a "+"-separated
     * list (e.g. a menu: "عيش + أرز + خضار") becomes a 'list' block instead of a
     * run-on 'text' sentence. Used anywhere admin free-text (itinerary day
     * details, trip stories, etc.) is rendered on the public site.
     */
    function text_segments(mixed $value, ?string $locale = null): array
    {
        $text = trim((string) (t($value, $locale) ?? ''));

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
