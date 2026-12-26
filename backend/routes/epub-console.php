<?php

use App\Reader\EpubImporter;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

Artisan::command('novels:import {--source=} {--force}', function (EpubImporter $importer) {
    $source = rtrim((string) ($this->option('source') ?: base_path('books/novel')), '/\\');
    if (! is_dir($source)) {
        $this->error('Không thấy thư mục EPUB: '.$source);

        return 1;
    }
    $files = glob($source.'/*.epub') ?: [];
    natcasesort($files);
    if (! $files) {
        $this->error('Không tìm thấy tệp .epub trong thư mục nguồn.');

        return 1;
    }

    $failed = 0;
    $slugs = [];
    foreach ($files as $path) {
        $name = basename($path);
        $slug = EpubImporter::slug($name);
        if (isset($slugs[$slug])) {
            $this->error('Tên tệp trùng slug, bỏ qua để tránh ghi nhầm: '.$name);
            $failed++;

            continue;
        }
        $slugs[$slug] = true;
        if (filesize($path) < 1) {
            $this->warn('Bỏ qua tệp rỗng: '.$name);

            continue;
        }
        $target = Storage::disk('novels')->path($slug.'/book.json');
        if (is_file($target) && ! $this->option('force')) {
            $this->line('Bỏ qua (đã nhập): '.$name);

            continue;
        }

        try {
            $book = $importer->import($path, (bool) $this->option('force'));
            $this->info(sprintf('%s · %d phần', $book['title'], $book['chapter_count']));
        } catch (Throwable $error) {
            $failed++;
            $this->error($name.': '.$error->getMessage());
        }
    }

    $disk = Storage::disk('novels');
    $root = rtrim($disk->path(''), '/\\');
    $catalog = [];
    foreach (glob($root.'/*/book.json') ?: [] as $path) {
        $book = json_decode((string) file_get_contents($path), true);
        if (! is_array($book) || ! isset($book['slug'], $book['title'], $book['author'], $book['chapter_count'])) {
            $this->error('Danh mục sách hiện có không hợp lệ: '.basename(dirname($path)));

            return 1;
        }
        $catalog[] = [
            'slug' => $book['slug'],
            'title' => $book['title'],
            'author' => $book['author'],
            'language' => $book['language'] ?? '',
            'chapter_count' => $book['chapter_count'],
            'format' => $book['format'] ?? 'epub',
        ];
    }
    usort($catalog, fn ($a, $b) => strnatcasecmp($a['title'], $b['title']));
    File::ensureDirectoryExists($root);
    $temporary = $root.'/catalog-'.bin2hex(random_bytes(4)).'.tmp';
    if (File::put($temporary, json_encode($catalog, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)) === false) {
        $this->error('Không thể ghi catalog tạm.');

        return 1;
    }
    $catalogPath = $root.'/catalog.json';
    $backup = $root.'/catalog-old-'.bin2hex(random_bytes(4)).'.tmp';
    if (is_file($catalogPath) && ! rename($catalogPath, $backup)) {
        File::delete($temporary);
        $this->error('Không thể giữ catalog hiện tại trước khi cập nhật.');

        return 1;
    }
    if (! rename($temporary, $catalogPath)) {
        if (is_file($backup) && ! rename($backup, $catalogPath)) {
            $this->error('Không thể lưu catalog; bản trước còn tại '.$backup);

            return 1;
        }
        File::delete($temporary);
        $this->error('Không thể lưu catalog EPUB.');

        return 1;
    }
    if (is_file($backup) && ! File::delete($backup)) {
        $this->error('Catalog đã cập nhật nhưng bản dự phòng cũ chưa được dọn: '.$backup);

        return 1;
    }
    $this->line(sprintf('Danh mục cập nhật: %d sách.', count($catalog)));

    return $failed ? 1 : 0;
})->purpose('Import local EPUB files into the authenticated family reading library');
