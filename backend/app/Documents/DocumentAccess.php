<?php

namespace App\Documents;

use App\Calendar\CalendarScope;
use Illuminate\Support\Facades\DB;

final class DocumentAccess
{
    public static function find(string $scope, int $space, int $document): object
    {
        if ($scope === 'family_group') {
            return DB::table('document_deadlines as d')
                ->join('document_deadline_family_shares as s', 's.document_deadline_id', '=', 'd.id')
                ->join('family_account_households as l', function ($join) {
                    $join->on('l.family_group_id', '=', 's.family_group_id')
                        ->on('l.household_id', '=', 's.household_id');
                })
                ->join('household_members as owner', function ($join) {
                    $join->on('owner.household_id', '=', 'l.household_id')
                        ->on('owner.user_id', '=', 'l.approved_by')
                        ->where('owner.role', 'owner');
                })
                ->join('family_group_members as member', function ($join) {
                    $join->on('member.family_group_id', '=', 's.family_group_id')
                        ->where('member.user_id', auth()->id());
                })
                ->where('s.family_group_id', $space)
                ->where('d.id', $document)
                ->first(['d.*']) ?? abort(404);
        }

        abort_unless(in_array($scope, ['personal', 'household'], true), 404);
        $tenant = new CalendarScope($scope, $space);

        return DB::table('document_deadlines')
            ->where($tenant->key, $space)
            ->where('id', $document)
            ->first() ?? abort(404);
    }
}
