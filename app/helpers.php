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
