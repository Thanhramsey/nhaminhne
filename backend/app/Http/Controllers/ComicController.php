<?php

namespace App\Http\Controllers;

use App\Comics\Library;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Comics are shared by every signed-in account; reading progress is per account.
final class ComicController
{
    public function index()
    {
        $rows = DB::table('comic_progress')->where('user_id', auth()->id())
            ->orderByDesc('updated_at')->orderByDesc('id')->get(['series', 'volume', 'page']);
        $progress = [];
        foreach ($rows as $row) {
            $mapped = Library::mapProgress($row->series, $row->volume, (int) $row->page);
            if ($mapped) {
                $row->volume = $mapped['volume'];
                $row->page = $mapped['page'];
            }
            $progress[$row->series.'/'.$row->volume] ??= $row;
        }

        return response()->json(['series' => Library::series(), 'progress' => array_values($progress)]);
    }

    public function show(string $series, string $volume)
    {
        $data = Library::volume($series, $volume) ?? abort(404);
        $page = DB::table('comic_progress')->where([
            'user_id' => auth()->id(),
            'series' => $series,
            'volume' => $volume,
        ])->value('page');
        if ($page === null && isset($data['source_volume'], $data['source_page_start'], $data['source_page_end'])) {
            $sourcePage = DB::table('comic_progress')->where([
                'user_id' => auth()->id(),
                'series' => $series,
                'volume' => $data['source_volume'],
            ])->value('page');
            if ($sourcePage !== null && $sourcePage >= $data['source_page_start'] && $sourcePage <= $data['source_page_end']) {
                $page = $sourcePage - $data['source_page_start'] + 1;
            }
        }

        return response()->json([
            'series_title' => $data['series_title'],
            'title' => $data['title'],
            'direction' => $data['direction'],
            'version' => $data['version'],
            'pages' => $data['pages'],
            'page' => (int) $page ?: 1,
        ]);
    }

    public function page(string $series, string $volume, int $page)
    {
        $path = Library::pageFile($series, $volume, $page);
        abort_unless($path && is_file($path), 404);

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
