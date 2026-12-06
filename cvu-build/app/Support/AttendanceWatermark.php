<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores attendance evidence with a visible audit watermark when the PHP
 * image extension is available. The browser also applies the watermark before
 * upload, which keeps the feature working on local PHP installs without GD.
 */
final class AttendanceWatermark
{
    public static function store(
        UploadedFile $file,
        string $directory,
        string $label,
        User $user,
        array $location = [],
    ): ?string {
        // Do not stamp a photo twice when the browser already stamped it.
        if (str_starts_with(strtolower($file->getClientOriginalName()), 'attendance-watermarked-')) {
            return $file->store($directory, 'local');
        }

        if (!self::available()) {
            return $file->store($directory, 'local');
        }

        $source = @file_get_contents($file->getRealPath());
        $image = $source === false ? false : @imagecreatefromstring($source);
        if (!$image) {
            return $file->store($directory, 'local');
        }

        try {
            $width = imagesx($image);
            $height = imagesy($image);
            $font = 5;
            $lineHeight = imagefontheight($font) + 4;
            $lines = self::lines($label, $user, $location);
            $boxHeight = ($lineHeight * count($lines)) + 18;
            $boxTop = max(0, $height - $boxHeight);

            imagealphablending($image, true);
            imagesavealpha($image, true);
            $background = imagecolorallocatealpha($image, 8, 18, 35, 42);
            $accent = imagecolorallocate($image, 255, 205, 83);
            $text = imagecolorallocate($image, 255, 255, 255);
            imagefilledrectangle($image, 0, $boxTop, $width, $height, $background);
            imagestring($image, $font, 12, $boxTop + 7, 'iServe | VERIFIED ATTENDANCE', $accent);
            foreach (array_slice($lines, 0, 3) as $index => $line) {
                imagestring($image, $font, 12, $boxTop + 7 + (($index + 1) * $lineHeight), $line, $text);
            }

            ob_start();
            imagejpeg($image, null, 90);
            $encoded = ob_get_clean();
            if (!is_string($encoded) || $encoded === '') {
                return $file->store($directory, 'local');
            }

            $path = trim($directory, '/').'/attendance-watermarked-'.Str::uuid().'.jpg';
            return Storage::disk('local')->put($path, $encoded) ? $path : null;
        } finally {
            imagedestroy($image);
        }
    }

    public static function available(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagejpeg');
    }

    private static function lines(string $label, User $user, array $location): array
    {
        $identity = trim($user->name.' - '.($user->student_id ?: 'Account #'.$user->id));
        $when = now()->format('Y-m-d H:i:s T');
        $coordinates = isset($location['latitude'], $location['longitude'])
            ? sprintf('GPS %.6f, %.6f +/- %sm', $location['latitude'], $location['longitude'], $location['accuracy_m'] ?? '?')
            : 'GPS unavailable';

        return [
            self::shorten($label.' - '.$when),
            self::shorten($identity),
            self::shorten($coordinates),
        ];
    }

    private static function shorten(string $value, int $max = 110): string
    {
        return Str::limit(preg_replace('/\s+/', ' ', trim($value)) ?: '', $max, '...');
    }
}
