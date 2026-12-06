<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Presentation helpers for GPS data attached to attendance evidence. */
final class AttendanceLocation
{
    public static function coordinates(?array $location): ?string
    {
        if (!is_array($location) || !is_numeric($location['latitude'] ?? null) || !is_numeric($location['longitude'] ?? null)) {
            return null;
        }

        return self::dms((float) $location['latitude'], 'N', 'S')
            .' '.self::dms((float) $location['longitude'], 'E', 'W');
    }

    public static function place(?array $location, ?string $fallback = null): string
    {
        foreach (['label', 'place_name', 'address'] as $key) {
            if (filled($location[$key] ?? null)) {
                return trim((string) $location[$key]);
            }
        }

        $fallback = trim((string) $fallback);
        if ($fallback !== '') {
            if (!Str::contains(Str::lower($fallback), ['urdaneta', 'pangasinan'])) {
                return $fallback.', Urdaneta City, Pangasinan';
            }

            return $fallback;
        }

        return 'Urdaneta City, Pangasinan';
    }

    private static function dms(float $value, string $positive, string $negative): string
    {
        $absolute = abs($value);
        $degrees = (int) floor($absolute);
        $minutes = (int) floor(($absolute - $degrees) * 60);
        $seconds = round((($absolute - $degrees) * 60 - $minutes) * 60, 1);

        if ($seconds >= 60) {
            $seconds = 0.0;
            $minutes++;
        }
        if ($minutes >= 60) {
            $minutes = 0;
            $degrees++;
        }

        return sprintf('%d°%02d\'%04.1f"%s', $degrees, $minutes, $seconds, $value < 0 ? $negative : $positive);
    }
}
