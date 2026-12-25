<?php

namespace App\Profiles;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ChildPhoto
{
    public static function limits(): array
    {
        $bytes = static function (string $value): int {
            $n = (float) $value;
            return (int) ($n * match (strtolower(substr(trim($value), -1))) { 'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1 });
        };
        $upload = $bytes(ini_get('upload_max_filesize'));
        $post = $bytes(ini_get('post_max_size'));
        $ceiling = min($upload > 0 ? $upload : PHP_INT_MAX, $post > 0 ? max(0, $post - 128 * 1024) : PHP_INT_MAX);

        return ['image_bytes' => min(20 * 1024 * 1024, $ceiling), 'video_bytes' => ChildVideoParts::MAX_BYTES,
            'part_bytes' => min(4 * 1024 * 1024, $ceiling)];
    }

    public static function store(UploadedFile $file, string $directory = 'child-photos'): string
    {
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        abort_unless($image, 422);
        if ($file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($file->getRealPath(), 'IFD0')['Orientation'] ?? 1;
            if ($orientation === 2) imageflip($image, IMG_FLIP_HORIZONTAL);
            elseif ($orientation === 3) $image = imagerotate($image, 180, 0);
            elseif ($orientation === 4) imageflip($image, IMG_FLIP_VERTICAL);
            elseif ($orientation === 5) { imageflip($image, IMG_FLIP_HORIZONTAL); $image = imagerotate($image, -90, 0); }
            elseif ($orientation === 6) $image = imagerotate($image, -90, 0);
            elseif ($orientation === 7) { imageflip($image, IMG_FLIP_HORIZONTAL); $image = imagerotate($image, 90, 0); }
            elseif ($orientation === 8) $image = imagerotate($image, 90, 0);
        }
        $w = imagesx($image);
        $h = imagesy($image);
        $ratio = min(1, 1600 / max($w, $h));
        $output = imagecreatetruecolor(max(1, (int) round($w * $ratio)), max(1, (int) round($h * $ratio)));
        imagefill($output, 0, 0, imagecolorallocate($output, 255, 255, 255));
        imagecopyresampled($output, $image, 0, 0, 0, 0, imagesx($output), imagesy($output), $w, $h);
        ob_start();
        imagejpeg($output, null, 85);
        $bytes = ob_get_clean();
        imagedestroy($image);
        imagedestroy($output);
        $path = $directory.'/'.Str::uuid().'.jpg';
        abort_unless(Storage::disk('local')->put($path, $bytes), 503);

        return $path;
    }
}
