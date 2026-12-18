<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarScope;
use App\Reminders\Inbox;
use Illuminate\Http\Request;

class InboxController
{
    public function sync(Request $request, Inbox $inbox, string $scope, int $space)
    {
        $tenant = new CalendarScope($scope, $space);
        $data = $request->validate(['after' => 'sometimes|integer|min:0', 'page' => 'sometimes|integer|min:1']);
        $user = $request->user()->id;
        $ids = Inbox::candidates($user)->where($tenant->key, $space)->where('id', '>', $data['after'] ?? 0)->orderBy('id')->limit(51)->pluck('id');
        foreach ($ids->take(50) as $id) {
            $inbox->sync($user, $id);
        }
        $query = Inbox::entries($user)->whereIn('event_id', $tenant->events()->select('id'))->where('due_on', '>=', Inbox::today()->subDays(29)->toDateString());
        $unread = (clone $query)->whereNull('read_at')->count();
        $list = $query->join('events', 'events.id', '=', 'inbox_items.event_id')->orderByDesc('due_on')->orderByDesc('inbox_items.id')->paginate(15, ['inbox_items.id', 'event_id', 'occurrence', 'due_on', 'read_at', 'events.title', 'events.reminder_time']);

        return response()->json(['items' => $list->items(), 'unread' => $unread, 'last_page' => $list->lastPage(), 'next' => $ids->count() > 50 ? $ids[49] : null])->header('Cache-Control', 'no-store');
    }

    public function read(Request $request, string $scope, int $space, int $item)
    {
        $tenant = new CalendarScope($scope, $space);
        $query = Inbox::entries($request->user()->id)->whereIn('event_id', $tenant->events()->select('id'))->where('id', $item);
        abort_unless($query->exists(), 404);
        $query->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);

        return response()->noContent();
    }
}
