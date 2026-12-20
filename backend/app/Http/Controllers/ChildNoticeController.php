<?php

namespace App\Http\Controllers;

use App\Reminders\ChildNotices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ChildNoticeController
{
    public function index(Request $r)
    {
        $r->validate(['page' => 'sometimes|integer|min:1|max:100000']);
        $query = ChildNotices::visible(auth()->id());
        $unread = (clone $query)->whereNull('n.read_at')->count();
        $page = $query->join('family_groups as f', 'f.id', '=', 'n.family_group_id')->orderByDesc('n.id')->paginate(12, ['n.id', 'n.read_at', 'n.created_at', 'n.family_group_id', 'f.name as family_name', 'r.child_id', 'r.title', 'r.recorded_on', 'p.name as child_name']);
        return response()->json(['items' => $page->items(), 'unread' => $unread, 'last_page' => $page->lastPage()])->header('Cache-Control', 'private, no-store');
    }

    public function show(int $id)
    {
        $entry = ChildNotices::visible(auth()->id())->where('n.id', $id)
            ->join('family_groups as f', 'f.id', '=', 'n.family_group_id')
            ->first(['n.read_at', 'n.family_group_id', 'f.name as family_name', 'p.name as child_name',
                'r.id', 'r.child_id', 'r.title', 'r.recorded_on', 'r.status', 'r.note', 'r.height_cm', 'r.weight_kg']) ?? abort(404);
        $entry->photos = DB::table('child_record_photos')->where('child_record_id', $entry->id)
            ->orderBy('id')->get(['id', 'mime'])->map(fn ($photo) => [
                'id' => $photo->id, 'mime' => $photo->mime,
                'url' => "/api/v1/children/{$entry->child_id}/records/{$entry->id}/photos/{$photo->id}?family_group={$entry->family_group_id}",
            ]);

        return response()->json($entry)->header('Cache-Control', 'private, no-store');
    }

    public function read(int $id)
    {
        $notice = ChildNotices::visible(auth()->id())->where('n.id', $id)->first(['n.id']) ?? abort(404);
        DB::table('child_record_notices')->where('id', $notice->id)->where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);
        return response()->noContent()->header('Cache-Control', 'private, no-store');
    }
}
