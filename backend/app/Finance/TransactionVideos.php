<?php

namespace App\Finance;

use App\Profiles\ChildPhoto;
use App\Profiles\ChildVideoParts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class TransactionVideos
{
    public const MIMES = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];

    private static function context(Book $book, string $uuid, int $total): string
    {
        return $book->id.':'.strtolower($uuid).':'.$total;
    }

    private static function path(Book $book, string $uuid, int $total): string
    {
        return 'finance-video-parts/'.(int) auth()->id().'/'.hash('sha256', self::context($book, $uuid, $total)).'.part';
    }

    public static function append(Book $book, Request $request): array
    {
        $book->write();
        $limit = ChildPhoto::limits()['part_bytes'];
        abort_unless($limit > 0, 503, 'Máy chủ chưa hỗ trợ tải video.');
        $data = $request->validate([
            'total' => 'required|integer|min:1|max:'.ChildVideoParts::MAX_BYTES,
            'media' => 'required|file|max:'.(int) ceil($limit / 1024),
        ]);
        $uuid = strtolower($request->route('upload'));
        abort_if($book->rows('finance_transaction_photos')->where('upload_uuid', $uuid)->exists(), 409, 'Video này đã được gắn vào giao dịch.');
        [$path, $offset] = ChildVideoParts::append($request, $limit, 'finance-video-parts', self::context($book, $uuid, (int) $data['total']));
        if ($path) self::mime($path);

        return ['offset' => $offset, 'complete' => $path !== null];
    }

    private static function mime(string $path): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file(Storage::disk('local')->path($path));
        abort_unless(isset(self::MIMES[$mime]), 422, 'Chỉ nhận video MP4, WebM hoặc MOV.');

        return $mime;
    }

    public static function attach(Book $book, int $transaction, array $uploads, array &$created, array &$removed): void
    {
        $disk = Storage::disk('local');
        foreach ($uploads as $upload) {
            $uuid = strtolower($upload['id']);
            abort_if($book->rows('finance_transaction_photos')->where('upload_uuid', $uuid)->exists(), 409, 'Video đã được gắn vào giao dịch.');
            $path = self::path($book, $uuid, (int) $upload['total']);
            abort_unless($disk->exists($path) && $disk->size($path) === (int) $upload['total'], 422, 'Video chưa tải đủ. Giữ biểu mẫu và thử tải lại.');
            $mime = self::mime($path);
            $target = 'finance-media/'.Str::uuid().'.'.self::MIMES[$mime];
            $created[] = $target;
            abort_unless($disk->copy($path, $target), 503, 'Chưa lưu được video.');
            $book->rows('finance_transaction_photos')->insert([
                'book_id' => $book->id, 'transaction_id' => $transaction, 'path' => $target,
                'mime' => $mime, 'upload_uuid' => $uuid, 'created_at' => now(),
            ]);
            $removed[] = $path;
        }
    }
}
