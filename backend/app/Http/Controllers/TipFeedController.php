<?php

namespace App\Http\Controllers;

use DOMDocument;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class TipFeedController
{
    private const FEEDS = [
        'life' => 'https://vnexpress.net/rss/gia-dinh.rss',
        'tech' => 'https://thanhnien.vn/rss/cong-nghe/thu-thuat.rss',
        'travel' => 'https://thanhnien.vn/rss/du-lich/choi-gi-an-dau-di-the-nao.rss',
    ];

    public function __invoke(string $channel)
    {
        abort_unless(isset(self::FEEDS[$channel]), 404);
        try {
            $items = Cache::remember('tips.rss.v1.'.$channel, 1800, function () use ($channel) {
                $response = Http::connectTimeout(2)->timeout(5)->withoutRedirecting()->get(self::FEEDS[$channel]);
                $xml = $response->body();
                $doc = new DOMDocument();
                if (!$response->ok() || strlen($xml) > 2000000 || stripos($xml, '<!DOCTYPE') !== false ||
                    !$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) ||
                    !$doc->getElementsByTagName('item')->length) {
                    throw new \RuntimeException();
                }
                $items = [];
                $host = parse_url(self::FEEDS[$channel], PHP_URL_HOST);
                foreach ($doc->getElementsByTagName('item') as $node) {
                    $field = static fn ($tag) => trim((string) $node->getElementsByTagName($tag)->item(0)?->textContent);
                    $url = $field('link');
                    $title = $this->plain($field('title'));
                    $time = strtotime($field('pubDate'));
                    if (!$time || !$title || $time > time() + 300 || $time < time() - 90 * 86400 ||
                        !preg_match('~^https://'.preg_quote($host, '~').'/[a-z0-9/-]+\.html?$~iD', $url)) continue;
                    if ($channel === 'life' && !preg_match('/\b(mẹo|bí quyết|kinh nghiệm|sai lầm|lưu ý|hướng dẫn|món ngon|thói quen|cách (?!mạng|nhau)|làm thế nào|làm sao|nên làm|không nên)\b/iu', $title)) continue;
                    if ($channel === 'tech' && !preg_match('/mẹo|thủ thuật|cách |cài đặt|nên |khắc phục|hướng dẫn|tính năng|lưu ý|giúp |tránh |bí quyết|làm sao|tối ưu|lỗi |vì sao/iu', $title)) continue;
                    $topic = $channel === 'life'
                        ? (preg_match('/bếp|món|nấu|cháo|bánh|cơm|luộc|chiên|rau|xào|nướng|thịt/iu', $title) ? 'food' : 'house')
                        : $channel;
                    $items[$url] = [
                        'id' => 'rss-'.hash('sha256', $url), 'url' => $url, 'topic' => $topic,
                        'title' => mb_substr($title, 0, 200),
                        'summary' => mb_substr($this->plain($field('description')), 0, 360),
                        'published' => gmdate('c', $time),
                    ];
                }
                usort($items, fn ($a, $b) => strcmp($b['published'], $a['published']));
                return array_slice($items, 0, 12);
            });
            return response()->json($items)->header('Cache-Control', 'private, no-store');
        } catch (\Throwable) {
            return response()->json(['message' => 'Chưa tải được mẹo mới.'], 503)->header('Cache-Control', 'no-store');
        }
    }

    private function plain(string $text): string
    {
        $plain = strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return trim(preg_replace('/\s+/u', ' ', $plain));
    }
}
