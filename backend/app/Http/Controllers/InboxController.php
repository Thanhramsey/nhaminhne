<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarScope;
use App\Reminders\Inbox;
use App\Reminders\LunarReminders;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class InboxController
{
    public function sync(Request $request, Inbox $inbox, string $scope, int $space)
    {
        $tenant = new CalendarScope($scope, $space);
        $data = $request->validate(['after' => 'sometimes|integer|min:0', 'page' => 'sometimes|integer|min:1', 'include_family' => 'sometimes|boolean']);
        $user = $request->user()->id;
        LunarReminders::sync($user);
        $includeFamily = $request->boolean('include_family', true);
        $ids = Inbox::candidates($user)->whereIn('id', $this->eventIds($tenant, $user, $includeFamily))->where('id', '>', $data['after'] ?? 0)->orderBy('id')->limit(51)->pluck('id');
        foreach ($ids->take(50) as $id) {
            $inbox->sync($user, $id);
        }
        $query = Inbox::entries($user)->whereIn('event_id', $this->eventIds($tenant, $user, $includeFamily))->where('due_on', '>=', Inbox::today()->subDays(29)->toDateString());
        $unread = (clone $query)->whereNull('read_at')->count();
        $list = $query->join('events', 'events.id', '=', 'inbox_items.event_id')->orderByDesc('due_on')->orderByDesc('inbox_items.id')->paginate(15, ['inbox_items.id', 'event_id', 'occurrence', 'due_on', 'read_at', 'events.title', 'events.reminder_time', 'events.family_group_id']);
        $lunarIds = DB::table('lunar_reminder_events')->where('user_id', $user)->whereIn('event_id', $list->pluck('event_id'))->pluck('event_id')->all();
        $families = DB::table('family_groups as f')->join('family_group_members as m', 'm.family_group_id', '=', 'f.id')->where('m.user_id', $user)->whereIn('f.id', $list->pluck('family_group_id')->filter())->pluck('f.name', 'f.id');
        foreach ($list as $item) {
            $item->personal_lunar = in_array($item->event_id, $lunarIds);
            $item->source_name = $item->family_group_id ? $families->get($item->family_group_id) : null;
        }

        return response()->json(['items' => $list->items(), 'unread' => $unread, 'last_page' => $list->lastPage(), 'next' => $ids->count() > 50 ? $ids[49] : null])->header('Cache-Control', 'no-store');
    }

    public function read(Request $request, string $scope, int $space, int $item)
    {
        $tenant = new CalendarScope($scope, $space);
        $query = Inbox::entries($request->user()->id)->whereIn('event_id', $this->eventIds($tenant, $request->user()->id))->where('id', $item);
        abort_unless($query->exists(), 404);
        $query->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);

        return response()->noContent();
    }

    private function eventIds(CalendarScope $tenant, int $user, bool $includeFamily = true)
    {
        return $tenant->readableEvents($includeFamily)->select('id')->union(DB::table('events')->where('owner_user_id', $user)->whereIn('id', LunarReminders::eventIds($user))->select('id'));
    }
}
