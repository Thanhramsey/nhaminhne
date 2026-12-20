<?php

namespace App\Http\Controllers;

use App\Reminders\FootballFeed;

final class FootballController
{
    public function detail(string $league, string $match, FootballFeed $feed)
    {
        try {
            $data = $feed->detail($league, (int) $match);
            return $data === null
                ? response()->json(['message' => 'Trận đấu không còn trong danh sách.'], 404)->header('Cache-Control', 'private, no-store')
                : response()->json($data)->header('Cache-Control', 'private, no-store');
        } catch (\Throwable) {
            return response()->json(['message' => 'Chưa tải được chi tiết trận đấu.'], 503)
                ->header('Cache-Control', 'private, no-store');
        }
    }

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
