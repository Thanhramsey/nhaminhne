<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarScope;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class DocumentExternalShareController
{
    public function manage(Request $request, string $scope, int $space, int $id, int $file, ?int $share = null)
    {
        abort_unless(in_array($scope, ['personal', 'household'], true), 404);
        if ($request->isMethod('post')) $this->requireSecure($request);

        return DB::transaction(function () use ($request, $scope, $space, $id, $file, $share) {
            DB::table($scope === 'personal' ? 'users' : 'households')
                ->where('id', $space)->lockForUpdate()->first(['id']) ?? abort(404);
            $tenant = new CalendarScope($scope, $space, true);
            $document = DB::table('document_deadlines')->where($tenant->key, $space)
                ->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            $tenant->authorize($document);
            DB::table('document_deadline_files')->where('document_deadline_id', $id)
                ->where('id', $file)->lockForUpdate()->first(['id']) ?? abort(404);

            $shares = DB::table('document_external_shares')->where('document_deadline_file_id', $file);
            if ($request->isMethod('get')) {
                return response()->json(['items' => (clone $shares)->where('expires_at', '>', now())
                    ->orderByDesc('id')->get(['id', 'expires_at'])
                    ->map(fn ($item) => ['id' => (int) $item->id, 'expires_at' => Carbon::parse($item->expires_at, 'UTC')->toIso8601String()])])
                    ->header('Cache-Control', 'private, no-store');
            }

            if ($request->isMethod('delete')) {
                abort_unless($share && (clone $shares)->where('id', $share)->delete(), 404);
                $this->audit($scope, $space, $id, 'documents.share_revoke');

                return response()->noContent()->header('Cache-Control', 'private, no-store');
            }

            (clone $shares)->where('expires_at', '<=', now())->delete();
            abort_if((clone $shares)->count() >= 10, 422, 'Mỗi tệp tối đa 10 link còn hiệu lực. Hãy thu hồi link không dùng.');
            $user = DB::table('users')->where('id', auth()->id())->whereNull('deleted_at')->lockForUpdate()->first(['account_session_version']) ?? abort(404);
            $token = bin2hex(random_bytes(32));
            $expires = now()->addHours(24);
            $shareId = DB::table('document_external_shares')->insertGetId([
                'document_deadline_file_id' => $file,
                'created_by' => auth()->id(),
                'household_id' => $scope === 'household' ? $space : null,
                'account_session_version' => $user->account_session_version,
                'token_hash' => hash('sha256', $token),
                'expires_at' => $expires,
                'created_at' => now(),
            ]);
            $this->audit($scope, $space, $id, 'documents.share_create');

            return response()->json(['id' => $shareId, 'token' => $token, 'expires_at' => $expires->toIso8601String()], 201)
                ->header('Cache-Control', 'private, no-store');
        }, 3);
    }

    public function view(Request $request)
    {
        $this->requireSecure($request);
        $token = $request->input('token');
        abort_unless(is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token), 404);
        $item = DB::table('document_external_shares as s')
            ->join('document_deadline_files as f', 'f.id', '=', 's.document_deadline_file_id')
            ->join('document_deadlines as d', 'd.id', '=', 'f.document_deadline_id')
            ->join('users as u', 'u.id', '=', 's.created_by')
            ->leftJoin('household_members as m', function ($join) {
                $join->on('m.household_id', '=', 's.household_id')->on('m.user_id', '=', 's.created_by');
            })
            ->where('s.token_hash', hash('sha256', $token))
            ->where('s.expires_at', '>', now())
            ->whereNull('u.deleted_at')
            ->where('u.must_change_password', false)
            ->whereColumn('u.account_session_version', 's.account_session_version')
            ->where(function ($query) {
                $query->where(function ($personal) {
                    $personal->whereNull('s.household_id')->whereColumn('d.owner_user_id', 's.created_by');
                })->orWhere(function ($household) {
                    $household->whereColumn('d.household_id', 's.household_id')
                        ->where(function ($role) {
                            $role->where('m.role', 'owner')->orWhere(function ($member) {
                                $member->where('m.role', 'member')->whereColumn('d.created_by', 's.created_by');
                            });
                        });
                });
            })->first(['f.path', 'f.mime']) ?? abort(404);
        abort_unless(in_array($item->mime, ['application/pdf', 'image/jpeg', 'image/png'], true), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($item->path), 404);

        return response()->file($disk->path($item->path), [
            'Content-Type' => $item->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function requireSecure(Request $request): void
    {
        abort_unless($request->isSecure() || app()->environment('testing'), 403, 'Chia sẻ tệp yêu cầu HTTPS; kiểm tra cấu hình proxy an toàn.');
    }

    private function audit(string $scope, int $space, int $document, string $action): void
    {
        DB::table('audit_logs')->insert(($scope === 'household' ? ['household_id' => $space] : []) + [
            'actor_id' => auth()->id(),
            'action' => $action,
            'subject_id' => $document,
            'created_at' => now(),
        ]);
    }
}
