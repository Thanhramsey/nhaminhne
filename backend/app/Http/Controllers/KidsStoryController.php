<?php

namespace App\Http\Controllers;

use DOMDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class KidsStoryController
{
    private const SOURCES = [
        'unin' => ['title' => 'Cô Ủn Ỉn · Chuyện kể cho bé', 'feed' => 'https://anchor.fm/s/fcad7684/podcast/rss', 'website' => 'https://podcasters.spotify.com/pod/show/moe-adal'],
        'fairytales' => ['title' => 'An Nguyen · Truyện cổ tích cho Bé', 'feed' => 'https://anchor.fm/s/10411e568/podcast/rss', 'website' => 'https://podcasters.spotify.com/pod/show/liam0968'],
        'vnpodcast' => ['title' => 'VNPodcast · Truyện cổ tích', 'feed' => 'https://anchor.fm/s/f32db7f4/podcast/rss', 'website' => 'https://podcasters.spotify.com/pod/show/vnpod139'],
    ];

    public function __invoke(Request $request, string $channel)
    {
        abort_unless(isset(self::SOURCES[$channel]), 404);
        $input = $request->validate(['q' => 'nullable|string|max:120', 'page' => 'nullable|integer|min:1|max:500']);
        $source = self::SOURCES[$channel];
        try {
            $catalog = Cache::remember('listen.kids.rss.v1.'.$channel, 1800, function () use ($source) {
                $response = Http::connectTimeout(4)->timeout(12)->withoutRedirecting()->get($source['feed']);
                $xml = $response->body();
                $doc = new DOMDocument();
                if (!$response->ok() || strlen($xml) > 3000000 || stripos($xml, '<!DOCTYPE') !== false ||
                    !$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                    throw new \RuntimeException();
                }
                $pattern = '~^'.preg_quote(dirname($source['feed']), '~').'/play/\d+/https%3A%2F%2Fd3ctxlq1ktw2nl\.cloudfront\.net%2F[\w%.-]+\.(?:m4a|mp3)$~iD';
                $items = [];
                foreach ($doc->getElementsByTagName('item') as $item) {
                    if (count($items) >= 600) break;
                    $field = static fn ($tag) => trim((string) $item->getElementsByTagName($tag)->item(0)?->textContent);
                    $explicit = trim((string) $item->getElementsByTagNameNS('http://www.itunes.com/dtds/podcast-1.0.dtd', 'explicit')->item(0)?->textContent);
                    if (in_array(strtolower($explicit), ['true', 'yes', 'explicit'], true)) continue;
                    $title = preg_replace('/\s+/u', ' ', strip_tags($field('title')));
                    $url = $item->getElementsByTagName('enclosure')->item(0)?->getAttribute('url');
                    if (!$title || !preg_match($pattern, (string) $url)) continue;
                    $date = strtotime($field('pubDate'));
                    $duration = trim((string) $item->getElementsByTagNameNS('http://www.itunes.com/dtds/podcast-1.0.dtd', 'duration')->item(0)?->textContent);
                    $items[$url] = ['id' => hash('sha256', $url), 'title' => mb_substr($title, 0, 220), 'url' => $url,
                        'published' => $date ? date_create('@'.$date)->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('Y-m-d') : null,
                        'duration' => preg_match('/^\d{1,5}(?::\d{2}){0,2}$/D', $duration) ? $duration : null,
                        'time' => $date ?: 0];
                }
                if (!$items) throw new \RuntimeException();
                usort($items, fn ($a, $b) => $b['time'] <=> $a['time']);

                return ['items' => array_map(fn ($item) => array_diff_key($item, ['time' => true]), array_values($items)), 'updated_at' => now()->toIso8601String()];
            });
            $query = mb_strtolower(Str::ascii(trim($input['q'] ?? '')));
            $items = array_values(array_filter($catalog['items'], static fn ($item) => !$query || str_contains(mb_strtolower(Str::ascii($item['title'])), $query)));
            $total = count($items);
            $page = (int) ($input['page'] ?? 1);
            $day = now('Asia/Ho_Chi_Minh')->toDateString();
            $suggested = $catalog['items'];
            usort($suggested, static fn ($a, $b) => strcmp(hash('sha256', $day.'|'.$a['id']), hash('sha256', $day.'|'.$b['id'])));

            return response()->json(['channel' => ['id' => $channel, 'title' => $source['title'], 'website' => $source['website']],
                'items' => array_slice($items, ($page - 1) * 12, 12), 'total' => $total,
                'today' => ['date' => $day, 'items' => array_slice($suggested, 0, 3)],
                'catalog_total' => count($catalog['items']), 'page' => $page, 'pages' => max(1, (int) ceil($total / 12)),
                'per_page' => 12, 'updated_at' => $catalog['updated_at']])->header('Cache-Control', 'private, no-store');
        } catch (\Throwable) {
            return response()->json(['message' => 'Chưa tải được kênh truyện này. Hãy thử lại hoặc chọn kênh khác.'], 503)->header('Cache-Control', 'private, no-store');
        }
    }
}
