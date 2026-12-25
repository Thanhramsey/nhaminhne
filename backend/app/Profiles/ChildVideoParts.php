<?php

namespace App\Profiles;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class ChildVideoParts
{
    public const MAX_BYTES = 100 * 1024 * 1024;

    // Called only under the existing user/profile locks, after record and version checks.
    public static function append(Request $request, int $limit, string $root = 'child-video-parts', ?string $context = null): array
    {
        abort_unless(in_array($root, ['child-video-parts', 'finance-video-parts', 'post-video-parts'], true), 500);
        $data = $request->validate([
            'offset' => 'required|integer|min:0|max:'.self::MAX_BYTES,
            'total' => 'required|integer|min:1|max:'.self::MAX_BYTES,
        ]);
        $offset = (int) $data['offset'];
        $total = (int) $data['total'];
        $file = $request->file('media');
        $length = $file->getSize();
        abort_unless($length > 0 && $length <= $limit && $offset + $length <= $total, 422);

        $folder = $root.'/'.(int) $request->user()->id;
        $key = $context ?? implode(':', [$request->route('id'), $request->route('record'), $request->input('request_id'), $total]);
        $path = $folder.'/'.hash('sha256', $key).'.part';
        $disk = Storage::disk('local');
        if (!$disk->exists($path)) {
            if ($offset !== 0) return [null, 0];
            self::prune($folder);
            abort_if(count($disk->files($folder)) >= 6, 429, 'Có quá nhiều video đang tải dở.');
            abort_unless($disk->makeDirectory($folder), 503);
        }
        $handle = fopen($disk->path($path), 'c+b');
        abort_unless($handle, 503);
        try {
            abort_unless(flock($handle, LOCK_EX), 503);
            $size = fstat($handle)['size'];
            if ($offset === $size) {
                abort_unless(fseek($handle, $offset) === 0, 503);
                $source = fopen($file->getRealPath(), 'rb');
                abort_unless($source, 503);
                try {
                    $copied = stream_copy_to_stream($source, $handle);
                    if ($copied !== $length || !fflush($handle)) {
                        ftruncate($handle, $offset);
                        abort(503);
                    }
                } finally {
                    fclose($source);
                }
                $size += $length;
            }
            // A repeated chunk after a lost response returns the committed offset.
            return [$size === $total ? $path : null, $size];
        } finally {
            fclose($handle);
        }
    }

    public static function prune(string $folder = 'child-video-parts'): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->allFiles($folder) as $path) {
            if (preg_match('~^(?:child|finance|post)-video-parts/\d+/[a-f0-9]{64}\.part$~D', $path)
                && $disk->lastModified($path) < time() - 86400) {
                $disk->delete($path);
            }
        }
    }
}
