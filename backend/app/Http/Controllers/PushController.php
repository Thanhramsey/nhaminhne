<?php

namespace App\Http\Controllers;

use App\Reminders\Push;
use App\Reminders\PushStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class PushController
{
    public function index(Request $r)
    {
        return response()->json(['publicKey' => Push::enabled() ? config('reminders.public') : null, 'devices' => DB::table('push_subscriptions')->where('user_id', $r->user()->id)->pluck('fingerprint'), 'status' => PushStatus::read()])->header('Cache-Control', 'no-store');
    }

    public function test(Request $r, Push $push)
    {
        abort_unless(Push::enabled(), 503);
        $data = $r->validate(['fingerprint' => 'required|string|size:64|regex:/\A[a-f0-9]+\z/']);
        $device = DB::table('push_subscriptions')->where('user_id', $r->user()->id)->where('fingerprint', $data['fingerprint'])->first();
        abort_unless($device, 404);
        try {
            $code = $push->send($device->encrypted_subscription, $device->id, true);
        } catch (\Throwable) {
            abort(503, 'Chưa kết nối được dịch vụ thông báo.');
        }
        if (in_array($code, [404, 410], true)) {
            DB::table('push_subscriptions')->where('id', $device->id)->where('user_id', $r->user()->id)->delete();
            abort(410, 'Đăng ký thiết bị hết hạn. Hãy bật thông báo lại.');
        }
        abort_unless($code >= 200 && $code < 300, 503, 'Dịch vụ chưa nhận yêu cầu gửi thông báo.');

        return response()->json(['accepted' => true], 202)->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $r)
    {
        abort_unless(Push::enabled(), 503);
        $data = $r->validate([
            'endpoint' => ['required', 'string', 'max:2048', 'regex:~\Ahttps://(?:fcm\.googleapis\.com|updates\.push\.services\.mozilla\.com|web\.push\.apple\.com)/[A-Za-z0-9_./:%=-]+\z~'],
            'keys' => 'required|array:p256dh,auth',
            'keys.p256dh' => ['required', 'string', 'regex:/\AB[A-Za-z0-9_-]{86}\z/'],
            'keys.auth' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{22}\z/'],
        ]);
        $key = hash('sha256', $data['endpoint']);
        $user = $r->user()->id;
        $blob = Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR));
        DB::transaction(function () use ($user, $key, $blob) {
            $device = DB::table('push_subscriptions')->where('fingerprint', $key)->where('user_id', $user);
            DB::table('push_subscriptions')->insertOrIgnore(['user_id' => $user, 'fingerprint' => $key, 'encrypted_subscription' => $blob, 'created_at' => now(), 'updated_at' => now()]);
            abort_unless($device->exists(), 409);
            $device->update(['encrypted_subscription' => $blob, 'updated_at' => now()]);
        });
        $r->session()->put('push_device', $key);

        return response()->noContent();
    }

    public function destroy(Request $r)
    {
        $data = $r->validate(['fingerprint' => 'required|string|size:64']);
        DB::table('push_subscriptions')->where('user_id', $r->user()->id)->where('fingerprint', $data['fingerprint'])->delete();

        return response()->noContent();
    }
}
