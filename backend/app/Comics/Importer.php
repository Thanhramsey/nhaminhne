<?php

namespace App\Comics;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

// Turns a MOBI, CBZ/ZIP or image folder into numbered WebP pages plus a manifest.
final class Importer
{
    private const IMAGES = '/\.(jpe?g|png|webp|gif)$/i';

    public static function isSource(string $path): bool
    {
        return is_dir($path) || preg_match('/\.(mobi|azw|cbz|zip)$/i', $path) === 1;
    }

    public static function isImageDirectory(string $path): bool
    {
        return is_dir($path) && (bool) array_filter(
            File::files($path),
            fn ($file) => preg_match(self::IMAGES, $file->getFilename()) === 1,
        );
    }

    public static function slug(string $name): string
    {
        return trim(substr(Str::slug($name), 0, 80), '-') ?: 'truyen-'.substr(sha1($name), 0, 8);
    }

    public static function volumeTitle(string $source): string
    {
        $name = is_dir($source) ? basename($source) : pathinfo($source, PATHINFO_FILENAME);

        return preg_match('/(\d+)\s*$/', $name, $m) ? 'Tập '.(int) $m[1] : $name;
    }

    /** @return array{pages:int,skipped:int,bytes:int} */
    public static function import(string $source, string $series, string $seriesTitle, ?string $direction, callable $progress, ?string $volumeTitle = null): array
    {
        $volume = self::slug(is_dir($source) ? basename($source) : pathinfo($source, PATHINFO_FILENAME));
        $folder = Library::root().'/'.$series;
        $work = $folder.'/.tmp-'.$volume;
        File::deleteDirectory($work);
        File::ensureDirectoryExists($work);

        try {
            [$total, $read] = self::open($source);
            $pages = [];
            $bytes = $skipped = 0;
            for ($i = 0; $i < $total; $i++) {
                $page = self::encode($read($i));
                if ($page) {
                    [$webp, $width, $height] = $page;
                    $pages[] = [$width, $height];
                    File::put($work.'/'.self::file(count($pages)), $webp);
                    $bytes += strlen($webp);
                } else {
                    $skipped++;
                }
                $progress($i + 1, $total);
            }
            if (! $pages) {
                throw new RuntimeException('Không đọc được trang ảnh nào.');
            }
            File::put($work.'/manifest.json', json_encode([
                'title' => $volumeTitle ?: self::volumeTitle($source),
                'version' => bin2hex(random_bytes(4)),
                // Vietnamese habit by default, even when a MOBI is flagged as right-to-left manga.
                'direction' => $direction ?? 'ltr',
                'pages' => $pages,
            ], JSON_UNESCAPED_UNICODE));
            File::deleteDirectory($folder.'/'.$volume);
            if (! rename($work, $folder.'/'.$volume)) {
                throw new RuntimeException('Không lưu được tập truyện.');
            }
            self::describe($series, $seriesTitle);
        } finally {
            File::deleteDirectory($work);
        }

        return ['pages' => count($pages), 'skipped' => $skipped, 'bytes' => $bytes];
    }

    public static function file(int $page): string
    {
        return sprintf('%04d.webp', $page);
    }

    /** Stored name of a series and the source files that were regrouped by hand. */
    public static function info(string $series): array
    {
        $path = Library::root()."/$series/series.json";

        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public static function describe(string $series, string $title): void
    {
        File::put(Library::root()."/$series/series.json", json_encode(['title' => $title] + self::info($series), JSON_UNESCAPED_UNICODE));
    }

    /** @return array{0:int,1:callable(int):string} */
    private static function open(string $source): array
    {
        if (is_dir($source)) {
            $files = array_values(array_filter(File::files($source), fn ($f) => preg_match(self::IMAGES, $f->getFilename()) === 1));
            $names = array_map(fn ($f) => $f->getPathname(), $files);
            natcasesort($names);
            $names = array_values($names);

            return [count($names), fn (int $i) => (string) file_get_contents($names[$i])];
        }
        if (preg_match('/\.(cbz|zip)$/i', $source)) {
            $zip = new ZipArchive;
            if ($zip->open($source, ZipArchive::RDONLY) !== true) {
                throw new RuntimeException('Không mở được tệp nén.');
            }
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if (preg_match(self::IMAGES, $name) && ! str_contains($name, '__MACOSX')) {
                    $names[] = $name;
                }
            }
            natcasesort($names);
            $names = array_values($names);

            return [count($names), fn (int $i) => (string) $zip->getFromName($names[$i])];
        }
        $mobi = new Mobi($source);
        $records = $mobi->pages();

        return [count($records), fn (int $i) => $mobi->record($records[$i])];
    }

    /** @return array{0:string,1:int,2:int}|null */
    private static function encode(string $bytes): ?array
    {
        $size = @getimagesizefromstring($bytes);
        if (! $size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > 40_000_000) {
            return null;
        }
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            return null;
        }
        [$width, $height] = $size;
        // Phone friendly widths; WebP cannot exceed 16383 px on either side.
        $scale = min(1, ($width > $height ? 1600 : 1080) / $width, 16000 / $height);
        imagepalettetotruecolor($image);
        if ($scale < 1) {
            $image = imagescale($image, (int) round($width * $scale), (int) round($height * $scale), IMG_BICUBIC);
        }
        ob_start();
        $ok = imagewebp($image, null, 75);
        $webp = (string) ob_get_clean();

        return $ok && $webp !== '' ? [$webp, imagesx($image), imagesy($image)] : null;
    }
}
