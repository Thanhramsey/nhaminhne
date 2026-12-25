<?php

namespace App\Finance;

use App\Profiles\ChildPhoto;
use App\Profiles\ChildVideoParts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class TransactionPhotos
{
    public static function apply(Book $book, Request $request, int $id, array &$created, array &$removed): void
    {
        $data = $request->validate([
            'photos' => 'sometimes|array|max:6',
            'photos.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=4096,max_height=4096',
            'remove_photo_ids' => 'sometimes|array|max:6', 'remove_photo_ids.*' => 'required|integer|min:1|distinct',
            'video_uploads' => 'sometimes|array|max:6',
            'video_uploads.*.id' => 'required|uuid|distinct',
            'video_uploads.*.total' => 'required|integer|min:1|max:'.ChildVideoParts::MAX_BYTES,
        ]);
        $query = $book->rows('finance_transaction_photos')->where('transaction_id', $id);
        $existing = (clone $query)->lockForUpdate()->get();
        $remove = $data['remove_photo_ids'] ?? [];
        foreach ($remove as $photoId) abort_unless($existing->contains('id', (int) $photoId), 404);
        $files = $request->file('photos', []);
        $videos = $data['video_uploads'] ?? [];
        abort_if($existing->count() - count($remove) + count($files) + count($videos) > 6, 422, 'Mỗi giao dịch tối đa 6 ảnh/video.');
        foreach ($existing->whereIn('id', $remove) as $photo) $removed[] = $photo->path;
        if ($remove) (clone $query)->whereIn('id', $remove)->delete();
        foreach ($files as $file) {
            $path = ChildPhoto::store($file, 'finance-photos');
            $created[] = $path;
            $book->rows('finance_transaction_photos')->insert(['book_id' => $book->id, 'transaction_id' => $id, 'path' => $path, 'created_at' => now()]);
        }
        TransactionVideos::attach($book, $id, $videos, $created, $removed);
    }

    public static function deleting(Book $book, int $id, array &$removed): void
    {
        foreach ($book->rows('finance_transaction_photos')->where('transaction_id', $id)->lockForUpdate()->pluck('path') as $path) $removed[] = $path;
    }

    public static function cleanup(array $paths): void
    {
        foreach ($paths as $path) {
            try { Storage::disk('local')->delete($path); } catch (\Throwable) { /* Keep private orphan for maintenance; never roll back an already committed transaction. */ }
        }
    }
}
