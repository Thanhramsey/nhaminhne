<?php

namespace App\Http\Controllers;

use App\Activities\Family;
use App\Activities\Group;
use App\Activities\Plan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ActivityController
{
    public function __invoke(Request $r, int $family)
    {
        try {
            $response = DB::transaction(function () use ($r, $family) {
                $space = new Family($family, ! $r->isMethodSafe());
                $action = $r->route()->getName();
                if ($action === 'activities.index') {
                    return response()->json($space->overview());
                }
                if ($action === 'activities.delegate') {
                    $space->delegate($r);
                } elseif ($action === 'activities.new-plan') {
                    $title = $r->validate(['title' => 'required|string|max:100'])['title'];

                    return response()->json(['id' => $space->create('plans', $title)], 201);
                } elseif ($action === 'activities.new-group') {
                    return response()->json(['id' => $space->createGroup($r)], 201);
                } elseif ($r->route('plan')) {
                    $plan = new Plan($space->plan((int) $r->route('plan')), $space->role);
                    if ($action === 'activities.plan') {
                        return response()->json($plan->details());
                    }
                    $plan->change(substr($action, strlen('activities.')), $r);
                } else {
                    $group = new Group($family, (int) $r->route('group'));
                    switch ($action) {
                        case 'activities.group':return response()->json($group->details());
                        case 'activities.expense':$group->expense($r);
                            break;
                        case 'activities.void':$group->void((int) $r->route('item'));
                            break;
                        case 'activities.pay':$group->pay($r);
                            break;
                        case 'activities.confirm':$group->confirm($r, (int) $r->route('item'));
                            break;
                        default:abort(404);
                    }
                }

                return response()->noContent();
            }, 3);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } catch (QueryException) {
            abort(503, 'Không cập nhật được hoạt động.');
        }
    }
}
