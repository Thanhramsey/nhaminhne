<?php

namespace App\Profiles;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class PostMedia
{
    public const MIMES = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];
    private static function context(int $family, string $uuid, int $total): string
    {
        return $family.':'.strtolower($uuid).':'.$total;
    }
    private static function mime(string $path): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file(Storage::disk('local')->path($path));
        abort_unless(isset(self::MIMES[$mime]), 422, 'Chỉ nhận video MP4, WebM hoặc MOV.');
        return $mime;
    }
    // Caller holds family/member/user locks and checks current membership.
    public static function append(int $family, Request $r): array
    {
        $limit = ChildPhoto::limits()['part_bytes'];
        abort_unless($limit > 0, 503);
        $v = $r->validate(['total' => 'required|integer|min:1|max:'.ChildVideoParts::MAX_BYTES,
            'media' => 'required|file|max:'.(int) ceil($limit / 1024)]);
        [$path, $offset] = ChildVideoParts::append($r, $limit, 'post-video-parts', self::context($family, $r->route('upload'), (int) $v['total']));
        if ($path) self::mime($path);
        return ['offset' => $offset, 'complete' => $path !== null];
    }
    public static function apply(int $family, int $post, Request $r, array &$created, array &$removed): void
    {
        $v = $r->validate([
            'photos' => 'sometimes|array|max:6',
            'photos.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=4096,max_height=4096',
            'remove_media_ids' => 'sometimes|array|max:6', 'remove_media_ids.*' => 'required|integer|min:1|distinct',
            'video_uploads' => 'sometimes|array|max:6', 'video_uploads.*.id' => 'required|uuid|distinct',
            'video_uploads.*.total' => 'required|integer|min:1|max:'.ChildVideoParts::MAX_BYTES,
        ]);
        $query = DB::table('family_post_media')->where('post_id', $post);
        $existing = (clone $query)->lockForUpdate()->get();
        $remove = $v['remove_media_ids'] ?? [];
        foreach ($remove as $id) abort_unless($existing->contains('id', (int) $id), 404);
        $images = $r->file('photos', []); $videos = $v['video_uploads'] ?? [];
        abort_if($existing->count() - count($remove) + count($images) + count($videos) > 6, 422, 'Mỗi bài tối đa 6 ảnh/video.');
        foreach ($existing->whereIn('id', $remove) as $item) $removed[] = $item->path;
        if ($remove) (clone $query)->whereIn('id', $remove)->delete();
        foreach ($images as $image) {
            $path = ChildPhoto::store($image, 'post-media'); $created[] = $path;
            DB::table('family_post_media')->insert(['post_id' => $post, 'path' => $path, 'mime' => 'image/jpeg', 'created_at' => now()]);
        }
        $disk = Storage::disk('local');
        foreach ($videos as $video) {
            $uuid = strtolower($video['id']);
            abort_if(DB::table('family_post_media as m')->join('family_posts as p', 'p.id', '=', 'm.post_id')
                ->where('p.family_group_id', $family)->where('p.author_user_id', auth()->id())->where('m.upload_uuid', $uuid)->exists(), 409);
            $path = 'post-video-parts/'.(int) auth()->id().'/'.hash('sha256', self::context($family, $uuid, (int) $video['total'])).'.part';
            abort_unless($disk->exists($path) && $disk->size($path) === (int) $video['total'], 422, 'Video chưa tải đủ.');
            $mime = self::mime($path); $target = 'post-media/'.Str::uuid().'.'.self::MIMES[$mime]; $created[] = $target;
            abort_unless($disk->copy($path, $target), 503);
            DB::table('family_post_media')->insert(['post_id' => $post, 'path' => $target, 'mime' => $mime, 'upload_uuid' => $uuid, 'created_at' => now()]);
            $removed[] = $path;
        }
    }
    public static function cleanup(array $paths): void
    {
        foreach ($paths as $path) { try { Storage::disk('local')->delete($path); } catch (\Throwable) { /* Private orphan for maintenance. */ } }
    }
}
