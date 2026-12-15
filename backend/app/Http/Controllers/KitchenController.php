<?php

namespace App\Http\Controllers;

use App\Kitchen\Recipes;
use Carbon\CarbonImmutable as Day;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class KitchenController
{
    public function __invoke(Request $r, int $household)
    {
        try {
            $result = DB::transaction(function () use ($r, $household) {
                DB::table('households')->where('id', $household)->lockForUpdate()->first(['id']);
                $role = DB::table('household_members')->where('household_id', $household)->where('user_id', auth()->id())->lockForUpdate()->value('role') ?? abort(404);
                $action = $r->route()->getName();
                if (! $r->isMethodSafe()) {
                    Gate::authorize('participate', $role);
                }
                $rows = fn (string $table) => DB::table($table)->where('household_id', $household);
                $insert = fn (string $table, array $data) => DB::table($table)->insertGetId(['household_id' => $household, 'created_at' => now(), 'updated_at' => now()] + $data);
                $author = fn (object $item) => Gate::authorize('write-finance', [$role, $item->created_by]);
                $week = null;
                if (in_array($action, ['kitchen.index', 'kitchen.generate', 'kitchen.shopping'], true)) {
                    $day = $r->validate(['week' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-24'])['week'];
                    $week = Day::parse($day)->startOfWeek()->toDateString();
                }
                if ($action === 'kitchen.index') {
                    $recipes = $rows('recipes')->orderBy('name')->get();
                    foreach ($recipes as $recipe) {
                        $recipe->ingredients = json_decode($recipe->ingredients, true);
                    }

                    return response()->json(['recipes' => $recipes, 'meals' => $rows('meal_plans')->whereBetween('day', [$week, Day::parse($week)->addDays(6)->toDateString()])->orderBy('day')->get(), 'shopping' => $rows('shopping_items')->where('week', $week)->orderBy('id')->get(), 'week' => $week]);
                }
                $id = $r->route('id');
                switch ($action) {
                    case 'kitchen.presets':
                        foreach (Recipes::PRESETS as $i => $preset) {
                            if ($rows('recipes')->where('preset', 'menu-'.$i)->exists()) {
                                continue;
                            }
                            $preset['ingredients'] = json_encode($preset['ingredients'], JSON_UNESCAPED_UNICODE);
                            $insert('recipes', ['created_by' => auth()->id(), 'preset' => 'menu-'.$i] + $preset);
                        }
                        break;
                    case 'kitchen.recipe':
                    case 'kitchen.recipe-change':
                        $query = $rows('recipes')->where('id', $id);
                        $old = $id ? $query->first() : null;
                        if ($id) {
                            abort_unless($old, 404);
                            $author($old);
                            $this->version($r, $old);
                        }
                        if ($r->isMethod('delete')) {
                            abort_if($rows('meal_plans')->where('recipe_id', $id)->exists(), 409);
                            $query->delete();
                            break;
                        }
                        $data = $r->validate(['name' => 'required|string|max:100', 'method' => 'nullable|string|max:2000', 'minutes' => 'required|integer|min:1|max:600', 'servings' => 'required|integer|min:1|max:50', 'ingredients' => 'required|array|list|min:1|max:40', 'ingredients.*' => 'array:name,quantity,unit', 'ingredients.*.name' => 'required|string|max:80', 'ingredients.*.quantity' => 'required|integer|min:1|max:100000', 'ingredients.*.unit' => 'required|in:g,ml,quả,củ,bó,phần,miếng,thìa']);
                        foreach ($data['ingredients'] as &$ingredient) {
                            $ingredient['name'] = trim($ingredient['name']);
                        }
                        unset($ingredient);
                        $data['ingredients'] = json_encode($data['ingredients'], JSON_UNESCAPED_UNICODE);
                        if ($id) {
                            $query->update($data + ['version' => $old->version + 1, 'updated_at' => now()]);
                        } else {
                            abort_if($rows('recipes')->count() >= 500, 422);
                            $insert('recipes', ['created_by' => auth()->id()] + $data);
                        }
                        break;
                    case 'kitchen.meal':
                        $data = $r->validate(['day' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31', 'slot' => 'required|in:breakfast,lunch,dinner', 'recipe_id' => 'required|integer']);
                        abort_unless($rows('recipes')->where('id', $data['recipe_id'])->exists(), 404);
                        $query = $rows('meal_plans')->where('day', $data['day'])->where('slot', $data['slot']);
                        $old = $query->first();
                        if ($old) {
                            $author($old);
                            $this->version($r, $old);
                            $query->update($data + ['version' => $old->version + 1, 'updated_at' => now()]);
                        } else {
                            $insert('meal_plans', ['created_by' => auth()->id()] + $data);
                        }
                        break;
                    case 'kitchen.meal-remove':
                        $query = $rows('meal_plans')->where('id', $id);
                        $old = $query->first() ?? abort(404);
                        $author($old);
                        $this->version($r, $old);
                        $query->delete();
                        break;
                    case 'kitchen.generate':
                        $use = $r->validate(['use_pantry' => 'sometimes|boolean'])['use_pantry'] ?? false;
                        $this->generate($household, $week, (bool) $use);
                        break;
                    case 'kitchen.shopping':
                        $data = $r->validate(['name' => 'required|string|max:80', 'unit' => 'required|in:g,ml,quả,củ,bó,phần,miếng,thìa', 'quantity' => 'required|integer|min:1|max:100000']);
                        abort_if($rows('shopping_items')->where('week', $week)->count() >= 500, 422);
                        $insert('shopping_items', ['manual' => true, 'week' => $week] + $data);
                        break;
                    case 'kitchen.check':
                        $query = $rows('shopping_items')->where('id', $id);
                        $item = $query->first() ?? abort(404);
                        $this->version($r, $item);
                        if ($r->isMethod('delete')) {
                            $query->delete();
                        } else {
                            $query->update($r->validate(['checked' => 'required|boolean']) + ['version' => $item->version + 1, 'updated_at' => now()]);
                        }
                        break;
                    default:abort(404);
                }
                DB::table('audit_logs')->insert(['actor_id' => auth()->id(), 'household_id' => $household, 'action' => $action, 'subject_id' => $id, 'created_at' => now()]);

                return response()->noContent();
            }, 3);
            $result->headers->set('Cache-Control', 'private, no-store');

            return $result;
        } catch (QueryException) {
            abort(503, 'Không cập nhật được căn bếp.');
        }
    }

    private function version(Request $r, object $row): void
    {
        $version = $r->validate(['version' => 'required|integer|min:1'])['version'];
        abort_if((int) $version !== $row->version, 409);
    }

    private function generate(int $household, string $week, bool $usePantry = false): void
    {
        $plans = DB::table('meal_plans')->where('household_id', $household)->whereBetween('day', [$week, Day::parse($week)->addDays(6)->toDateString()])->orderBy('day')->orderBy('id')->get();
        $recipes = DB::table('recipes')->where('household_id', $household)->whereIn('id', $plans->pluck('recipe_id'))->get()->keyBy('id');
        $items = [];
        $today = now('Asia/Ho_Chi_Minh')->toDateString();
        $stock = $usePantry ? DB::table('pantry_items')->where('household_id', $household)->where('quantity', '>', 0)->orderByRaw('expires_on IS NULL')->orderBy('expires_on')->orderBy('id')->get() : collect();
        foreach ($plans as $plan) {
            foreach (json_decode($recipes[$plan->recipe_id]->ingredients, true) as $ingredient) {
                $name = trim($ingredient['name']);
                $unit = $ingredient['unit'];
                $key = mb_strtolower($name).'|'.$unit;
                if (! isset($items[$key])) {
                    $items[$key] = ['name' => $name, 'unit' => $unit, 'quantity' => 0];
                }
                $needed = (int) $ingredient['quantity'];
                foreach ($stock as $lot) {
                    if (! $needed) {
                        break;
                    }
                    if (! $lot->quantity || mb_strtolower(trim($lot->name)).'|'.$lot->unit !== $key || ($lot->expires_on && $lot->expires_on < max($today, $plan->day))) {
                        continue;
                    }
                    $take = min($needed, $lot->quantity);
                    $needed -= $take;
                    $lot->quantity -= $take;
                }
                $items[$key]['quantity'] += $needed;
            }
        }
        $items = array_filter($items, fn ($item) => $item['quantity'] > 0);
        abort_if(count($items) + DB::table('shopping_items')->where('household_id', $household)->where('week', $week)->where('manual', true)->count() > 500, 422);
        $old = DB::table('shopping_items')->where('household_id', $household)->where('week', $week)->where('manual', false);
        $checked = $old->get()->keyBy(fn ($item) => mb_strtolower($item->name).'|'.$item->unit);
        $old->delete();
        foreach ($items as $key => $item) {
            $previous = $checked->get($key);
            DB::table('shopping_items')->insert(['household_id' => $household, 'week' => $week, 'checked' => $previous && $previous->quantity === $item['quantity'] ? $previous->checked : false, 'created_at' => now(), 'updated_at' => now()] + $item);
        }
    }
}
