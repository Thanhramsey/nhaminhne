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
            if (isset($info['volumes']) && is_array($info['volumes'])) {
                foreach ($info['volumes'] as $entry) {
                    if (! is_array($entry) || ! isset($entry['slug'])) {
                        continue;
                    }
                    $volume = self::catalogVolume(basename(dirname($file)), (string) $entry['slug'], $info);
                    if ($volume) {
                        $volumes[] = [
                            'slug' => $entry['slug'],
                            'title' => $volume['title'],
                            'pages' => count($volume['pages']),
                            'version' => $volume['version'],
                        ];
                    }
                }
            } else {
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
        if ($info && isset($info['volumes']) && is_array($info['volumes'])) {
            $manifest = self::catalogVolume($series, $volume, $info);
            return $manifest ? $manifest + ['series_title' => $info['title']] : null;
        }
        $manifest = self::json(self::root()."/$series/$volume/manifest.json");

        return $info && $manifest ? $manifest + ['series_title' => $info['title']] : null;
    }

    public static function pageFile(string $series, string $volume, int $page): ?string
    {
        $data = self::volume($series, $volume);
        if (! $data || $page < 1 || $page > count($data['pages'])) {
            return null;
        }

        $source = $data['source_volume'] ?? $volume;
        $sourcePage = isset($data['source_page_start']) ? $data['source_page_start'] + $page - 1 : $page;

        return self::root()."/$series/$source/".Importer::file($sourcePage);
    }

    /** Map a saved source-page position to its visible catalog volume without changing stored progress. */
    public static function mapProgress(string $series, string $volume, int $page): ?array
    {
        $info = self::json(self::root()."/$series/series.json");
        if (! $info || ! isset($info['volumes']) || ! is_array($info['volumes'])) {
            return null;
        }

        if (self::catalogVolume($series, $volume, $info)) {
            return ['volume' => $volume, 'page' => $page];
        }

        foreach ($info['volumes'] as $entry) {
            if (! is_array($entry) || ($entry['source'] ?? null) !== $volume) {
                continue;
            }
            $start = $entry['start_page'] ?? null;
            $end = $entry['end_page'] ?? null;
            if (is_int($start) && is_int($end) && $page >= $start && $page <= $end) {
                return ['volume' => $entry['slug'], 'page' => $page - $start + 1];
            }
        }

        return null;
    }

    private static function catalogVolume(string $series, string $slug, array $info): ?array
    {
        foreach ($info['volumes'] ?? [] as $entry) {
            if (! is_array($entry) || ! is_string($entry['slug'] ?? null)
                || ! preg_match('/^[a-z0-9-]{1,80}$/', $entry['slug']) || $entry['slug'] !== $slug) {
                continue;
            }
            $source = $entry['source'] ?? null;
            $start = $entry['start_page'] ?? null;
            $end = $entry['end_page'] ?? null;
            if (! is_string($source) || ! preg_match('/^[a-z0-9-]{1,80}$/', $source)
                || ! is_int($start) || ! is_int($end) || $start < 1 || $end < $start) {
                return null;
            }
            $manifest = self::json(self::root()."/$series/$source/manifest.json");
            if (! $manifest || ! is_array($manifest['pages'] ?? null) || $end > count($manifest['pages'])) {
                return null;
            }

            return [
                'title' => (string) ($entry['title'] ?? ''),
                'version' => substr(sha1(($manifest['version'] ?? '').'|'.$slug.'|'.$start.'|'.$end), 0, 8),
                'direction' => (string) ($manifest['direction'] ?? 'ltr'),
                'pages' => array_slice($manifest['pages'], $start - 1, $end - $start + 1),
                'source_volume' => $source,
                'source_page_start' => $start,
                'source_page_end' => $end,
            ];
        }

        return null;
    }
}
