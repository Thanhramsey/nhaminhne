<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use JsonException;

final class EpubLibraryController
{
    public function index()
    {
        $catalog = Storage::disk('novels')->path('catalog.json');
        abort_unless(is_file($catalog), 503, 'Thư viện EPUB chưa được nhập.');

        try {
            $books = json_decode((string) file_get_contents($catalog), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            report($error);
            abort(500, 'Danh mục EPUB không đọc được.');
        }
        abort_unless(is_array($books), 500, 'Danh mục EPUB không hợp lệ.');

        return response()->json(['books' => $books])->header('Cache-Control', 'private, no-store');
    }

    public function chapter(string $slug, int $chapter)
    {
        abort_unless(preg_match('/\A[a-z0-9-]{1,80}\z/', $slug) === 1, 404);
        $disk = Storage::disk('novels');
        $metadataPath = $disk->path($slug.'/book.json');
        abort_unless(is_file($metadataPath), 404);

        try {
            $metadata = json_decode((string) file_get_contents($metadataPath), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            report($error);
            abort(500, 'Thông tin EPUB không đọc được.');
        }
        abort_unless(is_array($metadata) && $chapter >= 1 && $chapter <= ($metadata['chapter_count'] ?? 0), 404);

        $path = $disk->path($slug.'/chapters/'.sprintf('%04d.json', $chapter));
        abort_unless(is_file($path), 404);
        try {
            $content = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            report($error);
            abort(500, 'Phần EPUB không đọc được.');
        }
        abort_unless(is_array($content) && is_array($content['lines'] ?? null), 500, 'Phần EPUB không hợp lệ.');

        return response()->json($content)->header('Cache-Control', 'private, no-store');
    }

    public function image(string $slug, string $image)
    {
        $disk = Storage::disk('novels');
        abort_unless(is_file($disk->path($slug.'/book.json')), 404);
        $path = $disk->path($slug.'/images/'.$image);
        abort_unless(is_file($path), 404);
        $mime = match (pathinfo($image, PATHINFO_EXTENSION)) {
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => abort(404),
        };

        return response()->file($path, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
