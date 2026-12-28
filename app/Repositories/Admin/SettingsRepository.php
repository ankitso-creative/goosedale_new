<?php

namespace App\Repositories\Admin;

use App\Models\LegacySetting;

class SettingsRepository
{
    public function perPage(?int $requested = null): int
    {
        if ($requested !== null) {
            return max(1, min(100, $requested));
        }
        $configured = (int) LegacySetting::where('type', 'result_per_page')->value('value');

        return $configured >= 1 && $configured <= 100 ? $configured : 15;
    }

    public function values(array $keys): array
    {
        return LegacySetting::whereIn('type', $keys)->pluck('value', 'type')->all();
    }

    public function save(array $values): void
    {
        foreach ($values as $key => $value) {
            LegacySetting::updateOrCreate(['type' => $key], ['value' => (string) $value]);
        }
    }
}
