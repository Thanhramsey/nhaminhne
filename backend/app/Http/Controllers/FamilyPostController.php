<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Spaces\Space;
use App\Profiles\{PostMedia, ChildPhoto};
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\QueryException;

final class FamilyPostController
{
    private function visible(int $family, string $table, string $alias)
    {
        return DB::table("$table as $alias")
            ->join('users as u', 'u.id', '=', "$alias.author_user_id")
            ->whereNull('u.deleted_at')->whereNull("$alias.deleted_at")
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('family_group_members as m')
                ->whereColumn('m.user_id', "$alias.author_user_id")->where('m.family_group_id', $family));
    }

    private function post(int $family, int $id, bool $lock = false)
    {
        $q = $this->visible($family, 'family_posts', 'p')->where('p.family_group_id', $family)->where('p.id', $id);
        return ($lock ? $q->lockForUpdate() : $q)->first(['p.*', 'u.name']) ?? abort(404);
    }

    private function dto(object $row, ?array $media = null): array
    {
        return ['id' => $row->id, 'author_id' => $row->author_user_id, 'author' => $row->name,
            'body' => $row->body, 'version' => $row->version ?? null,
            'created_at' => Carbon::parse($row->created_at, 'UTC')->toIso8601String(),
            'can_edit' => (int) $row->author_user_id === (int) auth()->id()] + ($media === null ? [] : ['photos' => $media]);
    }

    public function __invoke(Request $r, int $family, int|string|null $post = null, ?int $reply = null)
    {
        $created = $removed = [];
        try {
        $response = DB::transaction(function () use ($r, $family, $post, $reply, &$created, &$removed) {
            $write = !$r->isMethodSafe();
            $group = DB::table('family_groups')->where('id', $family);
            if ($write) $group->lockForUpdate();
            abort_unless($group->first(['id']), 404);
            $membership = DB::table('family_group_members')->where('family_group_id', $family)->where('user_id', auth()->id());
            if ($write) $membership->lockForUpdate();
            abort_unless($membership->first(['user_id']), 404);
            $actor = DB::table('users')->where('id', auth()->id());
            if ($write) $actor->lockForUpdate();
            abort_unless($actor->whereNull('deleted_at')->first(['id']), 403);
            abort_unless(Schema::hasTable('family_posts') && Schema::hasTable('family_post_replies'), 503, 'Mục đăng tin chưa sẵn sàng.');

            $action = $r->route()->getName();
            abort_unless(Schema::hasTable('family_post_media'), 503, 'Tệp bài đăng chưa sẵn sàng.');
            if ($action === 'posts.media-upload') return response()->json(PostMedia::append($family, $r));
            if ($action === 'posts.index') {
                $v = $r->validate(['before' => 'nullable|integer|min:1', 'author' => 'nullable|integer|min:1', 'q' => 'nullable|string|max:80']);
                $q = $this->visible($family, 'family_posts', 'p')->where('p.family_group_id', $family);
                if (!empty($v['before'])) $q->where('p.id', '<', $v['before']);
                if (!empty($v['author'])) $q->where('p.author_user_id', $v['author']);
                if (!empty($v['q'])) $q->where('p.body', 'like', '%'.$v['q'].'%');
                $rows = $q->orderByDesc('p.id')->limit(11)->get(['p.*', 'u.name']);
                $hasMore = $rows->count() > 10;
                $rows = $rows->take(10);
                $media = DB::table('family_post_media')->whereIn('post_id', $rows->pluck('id'))->orderBy('id')->get(['id', 'post_id', 'mime'])->groupBy('post_id');
                return response()->json(['items' => $rows->map(fn ($p) => $this->dto($p, $media->get($p->id, collect())->map(fn ($m) => ['id' => $m->id, 'mime' => $m->mime,
                    'url' => '/api/v1/families/'.$family.'/posts/'.$p->id.'/media/'.$m->id])->values()->all()))->values(),
                    'next' => $hasMore ? $rows->last()->id : null, 'media_limits' => ChildPhoto::limits()]);
            }
            if ($action === 'posts.create') {
                $v = $r->validate(['body' => 'nullable|string|max:3000', 'request_id' => 'required|uuid']);
                $body = trim($v['body'] ?? '');
                $existing = DB::table('family_posts')->where('family_group_id', $family)
                    ->where('author_user_id', auth()->id())->where('request_id', $v['request_id'])->first();
                if ($existing) {
                    abort_if($existing->deleted_at || $existing->body !== $body, 409, 'Bài đăng đã thay đổi. Hãy tải lại.');
                    return response()->json(['id' => $existing->id]);
                }
                $id = DB::table('family_posts')->insertGetId(['family_group_id' => $family, 'author_user_id' => auth()->id(),
                    'body' => $body, 'request_id' => $v['request_id'], 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
                PostMedia::apply($family, $id, $r, $created, $removed);
                abort_if($body === '' && !DB::table('family_post_media')->where('post_id', $id)->exists(), 422, 'Nhập nội dung hoặc chọn ảnh/video.');
                Space::Family->audit($family, 'posts.create', $id);
                return response()->json(['id' => $id], 201);
            }
            $parent = $this->post($family, $post, $write);
            if ($action === 'posts.media') {
                $media = DB::table('family_post_media')->where('post_id', $parent->id)->where('id', $r->route('media'))->first() ?? abort(404);
                abort_unless(Storage::disk('local')->exists($media->path), 404);
                $headers = ['Content-Type' => $media->mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
                return $r->boolean('download') ? response()->download(Storage::disk('local')->path($media->path), 'tep-bai-dang.'.(PostMedia::MIMES[$media->mime] ?? 'jpg'), $headers)
                    : response()->file(Storage::disk('local')->path($media->path), $headers);
            }
            if ($action === 'posts.update' || $action === 'posts.delete') {
                abort_unless((int) $parent->author_user_id === (int) auth()->id(), 403);
                $v = $r->validate(['version' => 'required|integer|min:1', 'body' => 'nullable|string|max:3000']);
                abort_unless((int) $parent->version === (int) $v['version'], 409, 'Bài đăng đã thay đổi. Hãy tải lại.');
                $change = ['version' => $parent->version + 1, 'updated_at' => now()];
                if ($action === 'posts.delete') $change['deleted_at'] = now();
                else {
                    $change['body'] = trim($v['body'] ?? '');
                    PostMedia::apply($family, $parent->id, $r, $created, $removed);
                    abort_if($change['body'] === '' && !DB::table('family_post_media')->where('post_id', $parent->id)->exists(), 422, 'Nhập nội dung hoặc giữ lại ảnh/video.');
                }
                DB::table('family_posts')->where('id', $parent->id)->update($change);
                Space::Family->audit($family, $action, $parent->id);
                return response()->noContent();
            }
            if ($action === 'posts.replies') {
                $v = $r->validate(['before' => 'nullable|integer|min:1']);
                $q = $this->visible($family, 'family_post_replies', 'c')->where('c.post_id', $parent->id);
                if (!empty($v['before'])) $q->where('c.id', '<', $v['before']);
                $rows = $q->orderByDesc('c.id')->limit(21)->get(['c.*', 'u.name']);
                $hasMore = $rows->count() > 20;
                $rows = $rows->take(20);
                return response()->json(['items' => $rows->map(fn ($c) => $this->dto($c))->values(),
                    'next' => $hasMore ? $rows->last()->id : null]);
            }
            if ($action === 'posts.reply') {
                $v = $r->validate(['body' => 'required|string|max:1000', 'request_id' => 'required|uuid']);
                $body = trim($v['body']);
                abort_if($body === '', 422, 'Hãy nhập phản hồi.');
                $existing = DB::table('family_post_replies')->where('post_id', $parent->id)
                    ->where('author_user_id', auth()->id())->where('request_id', $v['request_id'])->first();
                if ($existing) {
                    abort_if($existing->deleted_at || $existing->body !== $body, 409, 'Phản hồi đã thay đổi. Hãy tải lại.');
                    return response()->json(['id' => $existing->id]);
                }
                $id = DB::table('family_post_replies')->insertGetId(['post_id' => $parent->id, 'author_user_id' => auth()->id(),
                    'body' => $body, 'request_id' => $v['request_id'], 'created_at' => now(), 'updated_at' => now()]);
                Space::Family->audit($family, 'posts.reply', $id);
                return response()->json(['id' => $id], 201);
            }
            if ($action === 'posts.delete-reply') {
                $row = DB::table('family_post_replies')->where('post_id', $parent->id)->where('id', $reply)->whereNull('deleted_at')->lockForUpdate()->first() ?? abort(404);
                abort_unless((int) $row->author_user_id === (int) auth()->id(), 403);
                DB::table('family_post_replies')->where('id', $row->id)->update(['deleted_at' => now(), 'updated_at' => now()]);
                Space::Family->audit($family, 'posts.delete-reply', $row->id);
                return response()->noContent();
            }
            abort(404);
        });
        PostMedia::cleanup($removed);
        return $response->header('Cache-Control', 'private, no-store');
        } catch (\Throwable $error) {
            PostMedia::cleanup($created);
            if ($error instanceof QueryException) abort(503, 'Chưa lưu được bài đăng. Hãy thử lại.');
            throw $error;
        }
    }
}
