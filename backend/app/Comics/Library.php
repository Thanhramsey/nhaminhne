<?php

namespace App\Comics;

// Catalogue is read from manifest files so copying the folder is enough to deploy.
final class Library
{
    public static function root(): string
    {
        return rtrim(config('filesystems.disks.comics.root'), '/\\');
    }

    private static function json(string $path): ?array
    {
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($data) ? $data : null;
    }

    public static function series(): array
    {
        $result = [];
        foreach (glob(self::root().'/*/series.json') ?: [] as $file) {
            $info = self::json($file);
            if (! $info) {
                continue;
            }
            $volumes = [];
            foreach (glob(dirname($file).'/*/manifest.json') ?: [] as $path) {
                $volume = self::json($path);
                if ($volume && ! empty($volume['pages'])) {
                    $volumes[] = [
                        'slug' => basename(dirname($path)),
                        'title' => $volume['title'],
                        'pages' => count($volume['pages']),
                        'version' => $volume['version'],
                    ];
                }
            }
            if ($volumes) {
                usort($volumes, fn ($a, $b) => strnatcasecmp($a['title'], $b['title']));
                $result[] = ['slug' => basename(dirname($file)), 'title' => $info['title'], 'volumes' => $volumes];
            }
        }
        usort($result, fn ($a, $b) => strnatcasecmp($a['title'], $b['title']));

        return $result;
    }

    public static function volume(string $series, string $volume): ?array
    {
        $info = self::json(self::root()."/$series/series.json");
        $manifest = self::json(self::root()."/$series/$volume/manifest.json");

        return $info && $manifest ? $manifest + ['series_title' => $info['title']] : null;
    }
}
