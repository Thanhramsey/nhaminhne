<?php

namespace App\Http\Controllers;

use App\Reminders\FootballFeed;

final class FootballController
{
    public function __invoke(string $league, string $view, FootballFeed $feed)
    {
        try {
            return response()->json($feed->get($league, $view))->header('Cache-Control', 'private, no-store');
        } catch (\Throwable) {
            return response()->json(['message' => 'Chưa lấy được dữ liệu bóng đá.'], 503)
                ->header('Cache-Control', 'no-store');
        }
    }
}
