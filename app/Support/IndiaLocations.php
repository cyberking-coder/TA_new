<?php

namespace App\Support;

// State -> District -> [towns], from database/data/india-locations.json
// (built by database/data/build_india_locations.py from India Post + GeoNames).
class IndiaLocations
{
    public const OTHER = '__other';

    private static ?array $data = null;

    public static function path(): string
    {
        return database_path('data/india-locations.json');
    }

    public static function all(): array
    {
        return self::$data ??= json_decode((string) file_get_contents(self::path()), true) ?: [];
    }

    public static function districts(?string $state): array
    {
        return array_keys(self::all()[$state] ?? []);
    }

    public static function cities(?string $state, ?string $district): array
    {
        return self::all()[$state][$district] ?? [];
    }
}
