<?php

namespace App\Http\Controllers;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class OutageController
{
    public function __invoke()
    {
        $today = now('Asia/Ho_Chi_Minh')->toDateString();
        try {
            $data = Cache::remember('outages.gia-lai.'.$today, 900, function () use ($today) {
                $response = Http::connectTimeout(4)->timeout(9)->withoutRedirecting()
                    ->get('https://lichcupdien.org/lich-cup-dien-gia-lai');
                if (!$response->ok() || strlen($response->body()) > 3000000) {
                    throw new \RuntimeException();
                }
                $html = new DOMDocument();
                $html->loadHTML('<?xml encoding="UTF-8">'.$response->body(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                $xpath = new DOMXPath($html);
                $items = [];
                foreach ($xpath->query('//div[@class="lcd_detail_wrapper"]') as $block) {
                    $fields = [];
                    foreach ($xpath->query('.//div[@class="new_lcd_wrapper"]', $block) as $row) {
                        $key = trim($xpath->evaluate('string(.//span[@class="title_item_lcd_wrapper"])', $row));
                        $value = $xpath->evaluate('string(.//div[@class="item_content_lcd_wrapper"])', $row);
                        $fields[$key] = trim(preg_replace('/\s+/u', ' ', $value));
                    }
                    if (!preg_match('/^(\d{1,2}) tháng (\d{1,2}) năm (\d{4})$/u', $fields['Ngày:'] ?? '', $d)
                        || !checkdate((int) $d[2], (int) $d[1], (int) $d[3])
                        || !preg_match('/([01]\d|2[0-3]):[0-5]\d.*?([01]\d|2[0-3]):[0-5]\d/u', $fields['Thời gian:'] ?? '', $time)
                        || empty($fields['Điện lực:']) || empty($fields['Khu vực:'])) continue;
                    $day = sprintf('%04d-%02d-%02d', $d[3], $d[2], $d[1]);
                    if ($day < $today) continue;
                    $items[] = [
                        'day' => $day, 'start' => substr($time[0], 0, 5), 'end' => substr($time[0], -5),
                        'provider' => $fields['Điện lực:'], 'area' => $fields['Khu vực:'],
                        'status' => $fields['Trạng thái:'] ?? '',
                    ];
                }
                if (!$items) throw new \RuntimeException();
                usort($items, fn ($a, $b) => [$a['day'], $a['start']] <=> [$b['day'], $b['start']]);
                return ['items' => $items, 'checked' => now('Asia/Ho_Chi_Minh')->format('H:i d/m/Y')];
            });
        } catch (\Throwable) {
            return response()->json(['message' => 'Chưa lấy được lịch điện Gia Lai.'], 503)->header('Cache-Control', 'no-store');
        }

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
