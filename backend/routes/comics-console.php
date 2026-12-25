<?php

use App\Comics\Importer;
use App\Comics\Library;
use Illuminate\Support\Facades\Artisan;

Artisan::command('comics:import
    {folder? : Tên một thư mục bộ truyện trong nguồn, bỏ trống để quét tất cả}
    {--source= : Thư mục nguồn, mặc định backend/books}
    {--title= : Tên hiển thị của bộ truyện (dùng cùng folder)}
    {--direction= : rtl (đọc phải sang trái) hoặc ltr}
    {--force : Nhập lại tập đã có}', function () {
    $source = rtrim($this->option('source') ?: base_path('books'), '/\\');
    $direction = $this->option('direction');
    if ($direction && ! in_array($direction, ['rtl', 'ltr'], true)) {
        $this->error('--direction chỉ nhận rtl hoặc ltr.');

        return 1;
    }
    if ($this->option('title') && ! $this->argument('folder')) {
        $this->error('Dùng --title cùng tên thư mục bộ truyện.');

        return 1;
    }
    $folders = $this->argument('folder')
        ? [$source.DIRECTORY_SEPARATOR.basename($this->argument('folder'))]
        : (glob($source.'/*', GLOB_ONLYDIR) ?: []);
    $failed = 0;
    foreach ($folders as $folder) {
        if (! is_dir($folder)) {
            $this->error('Không thấy thư mục: '.$folder);

            return 1;
        }
        $series = Importer::slug(basename($folder));
        $info = Importer::info($series);
        $title = $this->option('title') ?: ($info['title'] ?? basename($folder));
        $volumes = array_filter(glob($folder.'/*') ?: [], Importer::isSource(...));
        natcasesort($volumes);
        foreach ($volumes as $volume) {
            $slug = Importer::slug(is_dir($volume) ? basename($volume) : pathinfo($volume, PATHINFO_FILENAME));
            $done = is_file(Library::root()."/$series/$slug/manifest.json") || in_array(basename($volume), $info['split'] ?? [], true);
            if (! $this->option('force') && $done) {
                $this->line("Bỏ qua (đã có): $title · ".basename($volume));

                continue;
            }
            $this->info("Đang nhập: $title · ".basename($volume));
            try {
                $bar = null;
                $result = Importer::import($volume, $series, $title, $direction, function (int $done, int $total) use (&$bar) {
                    $bar ??= $this->output->createProgressBar($total);
                    $bar->setProgress($done);
                });
                $bar?->finish();
                $this->newLine();
                $this->line(sprintf('  %d trang, %.1f MB, bỏ %d ảnh lỗi', $result['pages'], $result['bytes'] / 1048576, $result['skipped']));
            } catch (Throwable $error) {
                $failed++;
                $this->newLine();
                $this->error('  '.$error->getMessage());
            }
        }
        if ($this->option('title') && $info) {
            Importer::describe($series, $title);
        }
    }

    return $failed ? 1 : 0;
})->purpose('Import comic volumes (MOBI, CBZ, image folders) for the in-app reader');
