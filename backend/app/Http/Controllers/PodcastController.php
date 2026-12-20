<?php

namespace App\Http\Controllers;

use DOMDocument;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class PodcastController
{
    private const SOURCES = [
        'today' => 'https://vnexpress.net/rss/podcast/vnexpress-hom-nay.rss',
        'explain' => 'https://vnexpress.net/rss/podcast/giai-ma.rss',
        'box' => 'https://vnexpress.net/rss/podcast/hop-den.rss',
        'innovators' => 'https://anchor.fm/s/1029d909c/podcast/rss',
        'green' => 'https://anchor.fm/s/11b5a0ca0/podcast/rss',
        'vi' => 'https://www.voatiengviet.com/podcast/?zoneId=7159',
        'talk' => 'https://www.voatiengviet.com/podcast/?zoneId=6105',
        'en' => 'https://learningenglish.voanews.com/podcast/?zoneId=3521',
        'stories' => 'https://librivox.org/rss/5428',
    ];

    public function __invoke(string $show)
    {
        abort_unless(isset(self::SOURCES[$show]), 404);
        try {
            $items = Cache::remember('listen.rss.v2.'.$show, 1800, function () use ($show) {
                $response = Http::connectTimeout(4)->timeout(9)->withoutRedirecting()->get(self::SOURCES[$show]);
                $xml = $response->body();
                $doc = new DOMDocument();
                if (!$response->ok() || strlen($xml) > 3000000 || stripos($xml, '<!DOCTYPE') !== false ||
                    !$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                    throw new \RuntimeException();
                }
                $items = [];
                $pattern = match ($show) {
                    'today', 'explain', 'box' => '~^https://audio\.vnecdn\.net/vnexpress/[\w./-]+\.mp3$~iD',
                    'innovators', 'green' => '~^'.preg_quote(dirname(self::SOURCES[$show]), '~').'/play/\d+/https%3A%2F%2Fd3ctxlq1ktw2nl\.cloudfront\.net%2F[\w%.-]+\.(?:m4a|mp3)$~iD',
                    'stories' => '~^https://(?:www\.)?archive\.org/download/fairy_tales_every_child_should_know_1202_librivox/[\w-]+\.mp3$~iD',
                    default => '~^https://voa-audio\.voanews\.(eu|com)/[\w./-]+\.mp3$~iD',
                };
                foreach ($doc->getElementsByTagName('item') as $item) {
                    $url = $item->getElementsByTagName('enclosure')->item(0)?->getAttribute('url');
                    $title = trim((string) $item->getElementsByTagName('title')->item(0)?->textContent);
                    if (!$title || !preg_match($pattern, (string) $url)) continue;
                    $timestamp = strtotime(trim((string) $item->getElementsByTagName('pubDate')->item(0)?->textContent));
                    $items[$url] = ['id' => hash('sha256', $url), 'title' => mb_substr($title, 0, 220), 'url' => $url,
                        'published' => $timestamp ? date_create('@'.$timestamp)->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('Y-m-d') : null,
                        'time' => $timestamp ?: 0];
                }
                if (!$items) throw new \RuntimeException();
                if ($show !== 'stories') usort($items, fn ($a, $b) => $b['time'] <=> $a['time']);
                return array_map(fn ($item) => array_diff_key($item, ['time' => true]), array_slice(array_values($items), 0, 40));
            });
            return response()->json($items)->header('Cache-Control', 'private, no-store');
        } catch (\Throwable) {
            return response()->json(['message' => 'Chưa lấy được podcast.'], 503)->header('Cache-Control', 'no-store');
        }
    }
}
