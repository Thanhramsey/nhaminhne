<?php

namespace App\Http\Controllers;

use App\Comics\Importer;
use App\Comics\Library;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Comics are shared by every signed-in account; reading progress is per account.
final class ComicController
{
    public function index()
    {
        $progress = DB::table('comic_progress')->where('user_id', auth()->id())
            ->orderByDesc('updated_at')->orderByDesc('id')->get(['series', 'volume', 'page']);

        return response()->json(['series' => Library::series(), 'progress' => $progress]);
    }

    public function show(string $series, string $volume)
    {
        $data = Library::volume($series, $volume) ?? abort(404);

        return response()->json([
            'series_title' => $data['series_title'],
            'title' => $data['title'],
            'direction' => $data['direction'],
            'version' => $data['version'],
            'pages' => $data['pages'],
            'page' => (int) DB::table('comic_progress')->where(['user_id' => auth()->id(), 'series' => $series, 'volume' => $volume])->value('page') ?: 1,
        ]);
    }

    public function page(string $series, string $volume, int $page)
    {
        $path = Library::root()."/$series/$volume/".Importer::file($page);
        abort_unless($page > 0 && is_file($path), 404);

        // The URL carries the import version, so the device may keep its own copy.
        return response()->file($path, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'max-age=604800, immutable',
        ])->setPrivate();
    }

    public function progress(Request $request, string $series, string $volume)
    {
        $data = Library::volume($series, $volume) ?? abort(404);
        $page = $request->validate(['page' => 'required|integer|min:1|max:'.count($data['pages'])])['page'];
        DB::table('comic_progress')->upsert(
            [['user_id' => auth()->id(), 'series' => $series, 'volume' => $volume, 'page' => $page, 'updated_at' => now()]],
            ['user_id', 'series', 'volume'],
            ['page', 'updated_at'],
        );

        return response()->noContent();
    }
}
