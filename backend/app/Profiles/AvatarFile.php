<?php

namespace App\Profiles;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class AvatarFile
{
    public static function store(Request $r): string
    {
        $r->validate(['avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=2048,max_height=2048']);
        $image = @imagecreatefromstring(file_get_contents($r->file('avatar')->getRealPath()));
        abort_unless($image, 422);
        $w = imagesx($image);
        $h = imagesy($image);
        $ratio = min(1, 512 / max($w, $h));
        $output = imagecreatetruecolor(max(1, (int) round($w * $ratio)), max(1, (int) round($h * $ratio)));
        imagefill($output, 0, 0, imagecolorallocate($output, 255, 255, 255));
        imagecopyresampled($output, $image, 0, 0, 0, 0, imagesx($output), imagesy($output), $w, $h);
        ob_start();
        imagejpeg($output, null, 85);
        $bytes = ob_get_clean();
        imagedestroy($image);
        imagedestroy($output);
        $new = 'avatars/'.Str::uuid().'.jpg';
        abort_unless(Storage::disk('local')->put($new, $bytes), 503);

        return $new;
    }
}
