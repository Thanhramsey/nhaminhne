<?php

namespace App\Activities;

use App\Spaces\Space;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Plan
{
    public function __construct(private object $plan, private string $role) {}

    private function rows(string $table)
    {
        return DB::table($table)->where('plan_id', $this->plan->id);
    }

    public function details(): array
    {
        $members = Space::Family->members()->where('family_group_id', $this->plan->family_group_id)->select('user_id');
        $votes = $this->rows('plan_votes')->whereIn('user_id', $members)->get();
        $options = $this->rows('plan_options')->orderBy('day')->orderBy('hour')->get();
        foreach ($options as $option) {
            $option->votes = $votes->where('option_id', $option->id)->count();
        }
        $participants = $this->rows('plan_participants')->whereIn('user_id', $members)->get(['user_id', 'status']);

        return ['plan' => $this->plan, 'options' => $options, 'vote' => $votes->firstWhere('user_id', auth()->id())?->option_id, 'participants' => $participants, 'tasks' => $this->rows('checklist_items')->orderBy('id')->get()];
    }

    public function change(string $action, Request $r): void
    {
        $id = $this->plan->id;
        $by = ['plan_id' => $id, 'user_id' => auth()->id()];
        $new = ['plan_id' => $id, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()];
        if (in_array($action, ['option', 'vote', 'choose'], true)) {
            abort_if($this->plan->chosen_option_id, 409);
        }
        if (in_array($action, ['vote', 'choose'], true)) {
            $option = $r->validate(['option_id' => 'required|integer|min:1'])['option_id'];
            abort_unless($this->rows('plan_options')->where('id', $option)->exists(), 404);
        }
        switch ($action) {
            case 'option':
                $data = $r->validate(['day' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31', 'hour' => 'required|date_format:H:i', 'place' => 'required|string|max:120']);
                abort_if($this->rows('plan_options')->where($data)->exists(), 409);
                DB::table('plan_options')->insert($new + $data);
                break;
            case 'vote':
                DB::table('plan_votes')->updateOrInsert($by, ['option_id' => $option]);
                break;
            case 'choose':
                abort_unless($this->role === 'owner' || $this->plan->created_by === auth()->id(), 403);
                DB::table('plans')->where('id', $id)->where('family_group_id', $this->plan->family_group_id)->update(['chosen_option_id' => $option, 'updated_at' => now()]);
                break;
            case 'attendance':
                DB::table('plan_participants')->updateOrInsert($by, $r->validate(['status' => 'required|in:yes,no,maybe']));
                break;
            case 'task':
                DB::table('checklist_items')->insert($new + $r->validate(['title' => 'required|string|max:120']));
                break;
            case 'check':
                $item = $this->rows('checklist_items')->where('id', $r->route('item'));
                abort_unless($item->exists(), 404);
                $item->update($r->validate(['done' => 'required|boolean']) + ['updated_at' => now()]);
                break;
            default:abort(404);
        }
        Space::Family->audit($this->plan->family_group_id, 'plan.'.$action, $id);
    }
}
