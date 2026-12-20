<?php

namespace App\Http\Controllers;

use App\Reminders\MarketFeed;
use Illuminate\Http\Request;

final class MarketController
{
    public function __invoke(Request $r, string $product, MarketFeed $feed)
    {
        $input = $r->validate(['history' => 'sometimes|boolean']);
        try {
            return response()->json($feed->get($product, (bool) ($input['history'] ?? false)))
                ->header('Cache-Control', 'private, no-store');
        } catch (\Throwable) {
            return response()->json(['message' => 'Nguồn giá đang tạm thời chưa phản hồi. Vui lòng thử lại sau.'], 503)
                ->header('Cache-Control', 'private, no-store');
        }
    }
}
