<?php

namespace App\Reader;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

final class EpubImporter
{
    public static function slug(string $filename): string
    {
        return trim(substr(Str::slug(pathinfo($filename, PATHINFO_FILENAME)), 0, 80), '-') ?: 'book-'.substr(sha1($filename), 0, 8);
    }

    public static function parse(string $path): array
    {
        if (! is_file($path) || filesize($path) < 1) {
            throw new RuntimeException('Tệp EPUB trống hoặc không tồn tại.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Không mở được gói EPUB.');
        }

        try {
            $container = self::xml($zip->getFromName('META-INF/container.xml'), 'container.xml');
            $containerPath = self::text((new \DOMXPath($container))->query('//*[local-name()="rootfile"]')->item(0)?->attributes?->getNamedItem('full-path')?->nodeValue);
            if ($containerPath === '') {
                throw new RuntimeException('EPUB thiếu đường dẫn package document.');
            }
            $packagePath = self::archivePath('', $containerPath);
            $package = self::xml($zip->getFromName($packagePath), 'package document');
            $xpath = new \DOMXPath($package);
            $title = self::firstText($xpath, '//*[local-name()="metadata"]/*[local-name()="title"]');
            $creators = [];
            foreach ($xpath->query('//*[local-name()="metadata"]/*[local-name()="creator"]') ?: [] as $creator) {
                $value = self::text($creator->textContent);
                if ($value !== '') {
                    $creators[] = $value;
                }
            }
            $language = self::firstText($xpath, '//*[local-name()="metadata"]/*[local-name()="language"]');

            $manifest = [];
            foreach ($xpath->query('//*[local-name()="manifest"]/*[local-name()="item"]') ?: [] as $item) {
                $id = self::text($item->attributes?->getNamedItem('id')?->nodeValue);
                $href = self::text($item->attributes?->getNamedItem('href')?->nodeValue);
                $type = self::text($item->attributes?->getNamedItem('media-type')?->nodeValue);
                if ($id !== '' && $href !== '') {
                    $manifest[$id] = ['href' => $href, 'type' => $type];
                }
            }

            $packageDirectory = trim(str_replace('\\', '/', dirname($packagePath)), '.\/');
            $chapters = [];
            $images = [];
            $imagePaths = [];
            foreach ($xpath->query('//*[local-name()="spine"]/*[local-name()="itemref"]') ?: [] as $itemref) {
                if (strtolower(self::text($itemref->attributes?->getNamedItem('linear')?->nodeValue)) === 'no') {
                    continue;
                }
                $id = self::text($itemref->attributes?->getNamedItem('idref')?->nodeValue);
                $item = $manifest[$id] ?? null;
                if (! $item || ! in_array($item['type'], ['application/xhtml+xml', 'text/html'], true)) {
                    continue;
                }
                $entry = self::archivePath($packageDirectory, $item['href']);
                $content = $zip->getFromName($entry);
                if (! is_string($content)) {
                    throw new RuntimeException('Không đọc được mục EPUB: '.$entry);
                }
                $document = self::xml($content, $entry);
                $chapterXpath = new \DOMXPath($document);
                foreach ($chapterXpath->query('//script|//style|//noscript|//nav') ?: [] as $node) {
                    $node->parentNode?->removeChild($node);
                }
                $chapterTitle = self::firstText($chapterXpath, '//*[local-name()="body"]//*[local-name()="h1" or local-name()="h2" or local-name()="h3"]');
                $body = $chapterXpath->query('//*[local-name()="body"]')->item(0);
                $blocks = [];
                $buffer = '';
                if ($body) {
                    self::collectBlocks($body, $zip, dirname($entry), $images, $imagePaths, $blocks, $buffer);
                    self::flushText($blocks, $buffer);
                }
                $lines = [];
                foreach ($chapterXpath->query('//*[local-name()="body"]//*[local-name()="p" or local-name()="blockquote" or local-name()="pre"]') ?: [] as $paragraph) {
                    $line = self::text($paragraph->textContent);
                    if ($line !== '') {
                        $lines[] = $line;
                    }
                }
                if (! $lines) {
                    $line = self::text($body?->textContent);
                    if ($line !== '') {
                        $lines[] = $line;
                    }
                }
                if ($lines || $blocks) {
                    $chapters[] = ['title' => $chapterTitle ?: 'Phần '.(count($chapters) + 1), 'lines' => $lines, 'blocks' => $blocks];
                    if (count($chapters) > 999) {
                        throw new RuntimeException('EPUB có quá 999 phần đọc.');
                    }
                }
            }

            if (! $chapters) {
                throw new RuntimeException('Không tìm thấy phần văn bản có thể đọc trong EPUB.');
            }

            return [
                'title' => $title ?: pathinfo($path, PATHINFO_FILENAME),
                'author' => $creators ? implode(', ', array_unique($creators)) : 'Chưa rõ tác giả',
                'language' => $language,
                'chapters' => $chapters,
                'images' => $images,
            ];
        } finally {
            $zip->close();
        }
    }

    public function import(string $path, bool $force = false): array
    {
        $slug = self::slug(basename($path));
        $book = self::parse($path);
        $disk = Storage::disk('novels');
        $root = rtrim($disk->path(''), '/\\');
        File::ensureDirectoryExists($root);
        $work = $root.'/.tmp-'.$slug.'-'.bin2hex(random_bytes(4));
        $target = $root.'/'.$slug;
        $backup = $root.'/.old-'.$slug.'-'.bin2hex(random_bytes(4));

        if (File::exists($target) && ! $force) {
            throw new RuntimeException('Sách đã được nhập; dùng --force để thay thế.');
        }

        File::ensureDirectoryExists($work.'/chapters');
        $metadata = [
            'slug' => $slug,
            'title' => $book['title'],
            'author' => $book['author'],
            'language' => $book['language'],
            'chapter_count' => count($book['chapters']),
        ];
        try {
            self::write($work.'/book.json', json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            foreach ($book['chapters'] as $index => $chapter) {
                self::write($work.'/chapters/'.sprintf('%04d.json', $index + 1), json_encode($chapter, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            }
            if ($book['images']) {
                File::ensureDirectoryExists($work.'/images');
                foreach ($book['images'] as $name => $contents) {
                    self::write($work.'/images/'.$name, $contents);
                }
            }

            if (File::exists($target) && ! rename($target, $backup)) {
                throw new RuntimeException('Không thể giữ bản sách hiện tại trước khi thay thế.');
            }
            if (! rename($work, $target)) {
                if (File::exists($backup) && ! rename($backup, $target)) {
                    throw new RuntimeException('Không lưu được sách mới và không khôi phục được bản cũ; bản cũ còn tại '.$backup);
                }
                throw new RuntimeException('Không thể lưu sách đã nhập.');
            }
            if (File::exists($backup) && ! File::deleteDirectory($backup)) {
                throw new RuntimeException('Sách mới đã lưu nhưng không dọn được bản cũ tại '.$backup);
            }
        } finally {
            if (File::isDirectory($work)) {
                File::deleteDirectory($work);
            }
        }

        return $metadata;
    }

    private static function xml(string|false $content, string $label): \DOMDocument
    {
        if (! is_string($content) || $content === '') {
            throw new RuntimeException('EPUB thiếu nội dung XML: '.$label);
        }
        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument;
        try {
            $loaded = $document->loadXML($content, LIBXML_NONET | LIBXML_NOBLANKS);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        if (! $loaded) {
            throw new RuntimeException('XML EPUB không hợp lệ: '.$label);
        }

        return $document;
    }

    private static function archivePath(string $base, string $href): string
    {
        $path = parse_url($href, PHP_URL_PATH);
        if (! is_string($path) || $path === '' || str_contains($path, "\0")) {
            throw new RuntimeException('Đường dẫn mục EPUB không hợp lệ.');
        }
        $parts = $base === '' ? [] : explode('/', trim($base, '/'));
        foreach (explode('/', str_replace('\\', '/', rawurldecode($path))) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                if (! $parts) {
                    throw new RuntimeException('Đường dẫn mục EPUB vượt khỏi gói.');
                }
                array_pop($parts);

                continue;
            }
            $parts[] = $part;
        }

        return implode('/', $parts);
    }

    private static function collectBlocks(\DOMNode $node, ZipArchive $zip, string $base, array &$images, array &$imagePaths, array &$blocks, string &$buffer): void
    {
        if ($node instanceof \DOMText) {
            $buffer .= $node->nodeValue;

            return;
        }
        if (! $node instanceof \DOMElement) {
            return;
        }
        $tag = strtolower($node->localName);
        if (in_array($tag, ['script', 'style', 'noscript', 'nav'], true)) {
            return;
        }
        if (in_array($tag, ['img', 'image'], true)) {
            self::flushText($blocks, $buffer);
            $href = $node->getAttribute('src') ?: $node->getAttribute('href') ?: $node->getAttributeNS('http://www.w3.org/1999/xlink', 'href');
            $entry = self::archivePath($base === '.' ? '' : $base, $href);
            if (! isset($imagePaths[$entry])) {
                $stat = $zip->statName($entry);
                if (! $stat || $stat['size'] > 10485760) {
                    throw new RuntimeException('Không tìm thấy ảnh EPUB hoặc ảnh vượt quá 10 MiB.');
                }
                $contents = $zip->getFromName($entry);
                $info = is_string($contents) ? @getimagesizefromstring($contents) : false;
                $extension = match ($info['mime'] ?? '') {
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    'image/gif' => 'gif',
                    default => throw new RuntimeException('Ảnh EPUB có định dạng không được hỗ trợ.'),
                };
                $name = sprintf('%06d.%s', count($imagePaths) + 1, $extension);
                $imagePaths[$entry] = $name;
                $images[$name] = $contents;
            }
            $blocks[] = ['type' => 'image', 'image' => $imagePaths[$entry]];

            return;
        }
        $boundary = in_array($tag, ['p', 'div', 'section', 'article', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'li', 'br'], true);
        if ($boundary) self::flushText($blocks, $buffer);
        foreach ($node->childNodes as $child) {
            self::collectBlocks($child, $zip, $base, $images, $imagePaths, $blocks, $buffer);
        }
        if ($boundary) self::flushText($blocks, $buffer);
    }

    private static function flushText(array &$blocks, string &$buffer): void
    {
        $text = self::text($buffer);
        if ($text !== '') $blocks[] = ['type' => 'text', 'text' => $text];
        $buffer = '';
    }

    private static function firstText(\DOMXPath $xpath, string $query): string
    {
        return self::text($xpath->query($query)->item(0)?->textContent);
    }

    private static function write(string $path, string $contents): void
    {
        if (File::put($path, $contents) === false) {
            throw new RuntimeException('Không thể ghi tệp sách riêng tư.');
        }
    }

    private static function text(?string $value): string
    {
        $text = trim((string) $value);

        return preg_replace('/[\p{Z}\s]+/u', ' ', $text) ?? $text;
    }
}
