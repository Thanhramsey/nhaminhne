<?php

namespace App\Tools;

use App\Calendar\CalendarScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Registry
{
    public CalendarScope $tenant;

    public function __construct(public string $module, string $scope, int $space)
    {
        abort_unless(match ($module) {
            'people' => $scope === 'family_group','assets','vehicles' => $scope === 'household','bills' => in_array($scope, ['household', 'personal'], true),default => false
        }, 404);
        $this->tenant = new CalendarScope($scope, $space, true);
    }

    public function rows()
    {
        return DB::table('tool_records')->where('module', $this->module)->where($this->tenant->key, $this->tenant->id);
    }

    public function record(int $id): object
    {
        return $this->rows()->where('id', $id)->lockForUpdate()->first() ?? abort(404);
    }

    public function write(?object $row = null): void
    {
        $this->tenant->authorize($row);
    }

    public function fields(Request $r): array
    {
        $data = $r->validate([
            'name' => 'required|string|max:100',
            'details' => 'present|array:birth,death,anniversary,purchased,warranty,maintenance,shop,serial,odo,insurance,inspection,due,period,amount,note,next_km',
            'details.birth' => 'nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:2099-12-31',
            'details.death' => 'nullable|date_format:Y-m-d|after_or_equal:details.birth|before_or_equal:2099-12-31',
            'details.anniversary' => 'nullable|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31',
            'details.purchased' => 'nullable|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31',
            'details.warranty' => 'nullable|date_format:Y-m-d|after_or_equal:details.purchased|before_or_equal:2099-12-31',
            'details.maintenance' => 'nullable|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31',
            'details.insurance' => 'nullable|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31',
            'details.inspection' => 'nullable|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31',
            'details.due' => 'nullable|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31',
            'details.period' => 'nullable|integer|min:1|max:12',
            'details.amount' => 'nullable|integer|min:0|max:999999999999',
            'details.next_km' => 'nullable|integer|min:0|max:10000000',
            'details.odo' => 'nullable|integer|min:0|max:10000000',
            'details.note' => 'nullable|string|max:240', 'details.shop' => 'nullable|string|max:120', 'details.serial' => 'nullable|string|max:100',
            'reminder' => 'nullable|array:date,label,recurrence',
            'reminder.date' => 'required_with:reminder|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31',
            'reminder.label' => 'required_with:reminder|string|max:30',
            'reminder.recurrence' => 'required_with:reminder|in:once,monthly,yearly,lunar',
        ]);
        $allowed = match ($this->module) {
            'people' => ['birth', 'death', 'anniversary', 'note'],'assets' => ['purchased', 'warranty', 'maintenance', 'shop', 'serial', 'note'],'vehicles' => ['next_km', 'odo', 'insurance', 'inspection', 'maintenance', 'note'],'bills' => ['due', 'period', 'amount', 'note']
        };
        $details = array_intersect_key($data['details'], array_flip($allowed));

        if ($this->module === 'bills') {
            $existing = $r->route('id') ? $this->record((int) $r->route('id')) : null;
            $old = $existing ? json_decode($existing->details, true) : [];
            if (isset($details['due'])) {
                $details['anchor_day'] = ($old['due'] ?? null) === $details['due'] ? ($old['anchor_day'] ?? (int) substr($details['due'], 8)) : (int) substr($details['due'], 8);
            }
        }

        $fields = ['name' => $data['name'], 'details' => json_encode($details, JSON_THROW_ON_ERROR)];
        if ($this->module !== 'vehicles') {
            abort_if($r->filled('vehicle_type') || $r->filled('license_plate'), 422);
        } else {
            $vehicle = $r->validate(['vehicle_type' => 'sometimes|nullable|in:car,motorcycle,electric_motorcycle', 'license_plate' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/\A[0-9A-Za-z .-]+\z/']]);
            if (array_key_exists('license_plate', $vehicle)) {
                $plate = $vehicle['license_plate'] === null ? null : strtoupper(preg_replace('/[ .-]/', '', $vehicle['license_plate']));
                abort_if($plate !== null && (strlen($plate) < 3 || strlen($plate) > 20), 422);
                if ($plate !== null) {
                    $existing = $this->rows()->where('license_plate', $plate);
                    if ($r->route('id')) {
                        $existing->where('id', '!=', (int) $r->route('id'));
                    }
                    abort_if($existing->exists(), 409, 'Biển số đã có trong hộ này.');
                }
                $vehicle['license_plate'] = $plate;
            }
            $fields += $vehicle;
        }

        return $fields;
    }

    public function reminder(Request $r, object $row): void
    {
        // Opt-in, using exactly the same event and recurrence rules as the calendar.
        $input = $r->input('reminder');
        if ($row->event_id) {
            DB::table('events')->where('id', $row->event_id)->delete();
            $this->rows()->where('id', $row->id)->update(['event_id' => null]);
        }
        if (! $input) {
            return;
        }
        $event = DB::table('events')->insertGetId([
            $this->tenant->key => $this->tenant->id, 'created_by' => $row->created_by,
            'title' => mb_substr($input['label'].' · '.$row->name, 0, 120), 'starts_on' => $input['date'],
            'recurrence' => $input['recurrence'], 'leap_policy' => 'regular', 'missing_policy' => 'last', 'lead_days' => 3,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->rows()->where('id', $row->id)->update(['event_id' => $event]);
    }

    public function link(Request $r): void
    {
        abort_unless($this->module === 'people', 404);
        $this->write();
        $data = $r->validate(['from_person_id' => 'required|integer', 'to_person_id' => 'required|integer|different:from_person_id', 'kind' => 'required|in:parent,spouse']);
        $a = $this->record((int) $data['from_person_id']);
        $b = $this->record((int) $data['to_person_id']);
        // Lock the space so competing edges cannot create a cycle.
        $edges = DB::table('family_relationships')->where('family_group_id', $this->tenant->id)->get();
        if ($data['kind'] === 'parent') {
            $pending = [$b->id];
            $visited = [];
            while ($pending) {
                $node = array_pop($pending);
                abort_if($node === $a->id, 422, 'Quan hệ tạo vòng cha mẹ – con.');
                if (isset($visited[$node])) {
                    continue;
                }
                $visited[$node] = true;
                foreach ($edges->where('kind', 'parent')->where('from_person_id', $node) as $edge) {
                    $pending[] = $edge->to_person_id;
                }
            }
            $da = json_decode($a->details, true);
            $db = json_decode($b->details, true);
            abort_if(! empty($da['birth']) && ! empty($db['birth']) && $da['birth'] >= $db['birth'], 422);
        } elseif ($a->id > $b->id) {
            $data['from_person_id'] = $b->id;
            $data['to_person_id'] = $a->id;
        }
        abort_if(DB::table('family_relationships')->where($data)->exists(), 409);
        DB::table('family_relationships')->insert(['family_group_id' => $this->tenant->id, 'created_at' => now(), 'updated_at' => now()] + $data);
    }
}
