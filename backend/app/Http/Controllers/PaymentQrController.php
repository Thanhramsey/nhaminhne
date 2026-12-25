<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class PaymentQrController
{
    private function metadata(User $user)
    {
        return response()->json([
            'has_image' => (bool) $user->payment_qr_path,
            'version' => (int) $user->payment_qr_version,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request)
    {
        if ($request->isMethodSafe()) {
            return $this->metadata(User::whereKey(auth()->id())->whereNull('deleted_at')->firstOrFail());
        }
        $data = $request->validate(['version' => 'required|integer|min:0']);
        $new = null;
        if ($request->isMethod('post')) {
            $request->validate(['image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:min_width=64,min_height=64,max_width=3072,max_height=3072']);
            // GD may return an image even for incomplete JPEG data, filling the rest grey.
            // Reject decoder warnings instead of replacing a valid QR with a partial image.
            $decodeWarning = false;
            set_error_handler(function () use (&$decodeWarning) {
                $decodeWarning = true;
                return true;
            });
            try {
                $image = imagecreatefromstring(file_get_contents($request->file('image')->getRealPath()));
            } finally {
                restore_error_handler();
            }
            if ($decodeWarning || !$image) {
                if ($image) imagedestroy($image);
                abort(422, 'Ảnh chưa đọc đầy đủ. Hãy chọn lại ảnh gốc hoặc ảnh chụp màn hình QR.');
            }
            // Lossless PNG, no cropping or rescaling: preserve QR modules and quiet zone.
            $output = imagecreatetruecolor(imagesx($image), imagesy($image));
            imagefill($output, 0, 0, imagecolorallocate($output, 255, 255, 255));
            imagecopy($output, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
            ob_start();
            $encoded = imagepng($output, null, 6);
            $bytes = ob_get_clean();
            imagedestroy($image);
            imagedestroy($output);
            abort_unless($encoded && $bytes, 422);
            $new = 'payment-qrs/'.Str::uuid().'.png';
            abort_unless(Storage::disk('local')->put($new, $bytes), 503);
        }
        try {
            [$user, $old] = DB::transaction(function () use ($data, $new) {
                $user = User::whereKey(auth()->id())->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
                abort_unless((int) $user->payment_qr_version === (int) $data['version'], 409, 'Ảnh QR đã thay đổi. Hãy tải lại trước khi lưu.');
                $old = $user->payment_qr_path;
                $user->payment_qr_path = $new;
                $user->payment_qr_version = (int) $user->payment_qr_version + 1;
                $user->save();

                return [$user, $old];
            }, 3);
        } catch (\Throwable $error) {
            if ($new) Storage::disk('local')->delete($new);
            throw $error;
        }
        if ($old) Storage::disk('local')->delete($old);

        return $this->metadata($user);
    }

    public function image(Request $request)
    {
        $user = User::whereKey(auth()->id())->whereNull('deleted_at')->firstOrFail();
        $path = $user->payment_qr_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'qr-nhan-tien.png', [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'",
        ]);
    }
}
