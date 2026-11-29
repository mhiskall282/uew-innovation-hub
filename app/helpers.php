<?php

declare(strict_types=1);

use App\Services\SettingsService;
use App\Support\SiteContent;

if (! function_exists('site_content')) {
    /**
     * Editable website text (Workspace > Website content). Falls back to the
     * registered default when the stored value is empty.
     */
    function site_content(string $key): string
    {
        $value = app(SettingsService::class)->get($key);

        return is_string($value) && trim($value) !== '' ? $value : (SiteContent::defaults()[$key] ?? '');
    }
}
