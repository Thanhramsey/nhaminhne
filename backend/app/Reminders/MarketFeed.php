<?php

namespace App\Reminders;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class MarketFeed
{
    private const COFFEE = ['gia-lai' => 'Gia Lai', 'dak-lak' => 'Đắk Lắk', 'lam-dong' => 'Lâm Đồng', 'dak-nong' => 'Đắk Nông'];
    private const GOLD = ['SJL1L10' => 'SJC 9999', 'SJ9999' => 'Nhẫn SJC', 'DOHNL' => 'DOJI Hà Nội', 'DOHCML' => 'DOJI TP.HCM', 'BT9999NTT' => 'Bảo Tín 9999'];

    private function fetch(string $url): string
    {
        $r = Http::connectTimeout(3)->timeout(6)->retry(2, 200,
            fn (\Exception $e) => $e instanceof \Illuminate\Http\Client\ConnectionException)->withoutRedirecting()->get($url);
        if (!$r->ok() || strlen($r->body()) > 2000000) throw new RuntimeException();
        return $r->body();
    }

    private function document(string $html): DOMXPath
    {
        $doc = new DOMDocument();
        $doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        return new DOMXPath($doc);
    }

    private function day(string $s): ?string
    {
        if (!preg_match('~(\d{2})/(\d{2})/(\d{4})~', $s, $m)) return null;
        if (!checkdate((int) $m[2], (int) $m[1], (int) $m[3])) return null;
        $day = "$m[3]-$m[2]-$m[1]";
        return $day <= now('Asia/Ho_Chi_Minh')->toDateString() ? $day : null;
    }

    private function price(mixed $n): ?int
    {
        if (is_string($n) && preg_match('/^[\d.,\s]+$/u', $n)) $n = preg_replace('/[.,\s]/u', '', $n);
        return is_numeric($n) && (float) $n === floor((float) $n) && $n > 0 && $n < 1000000000000 ? (int) $n : null;
    }

    private function gold(bool $history): array
    {
        $url = 'https://vang.today/api/prices'.($history ? '?type=SJL1L10&days=30' : '');
        $body = json_decode($this->fetch($url), true, 64, JSON_THROW_ON_ERROR);
        $rows = [];
        $days = $history ? ($body['history'] ?? []) : [['date' => $body['date'] ?? '', 'prices' => $body['prices'] ?? []]];
        foreach ($days as $day) {
            $date = $day['date'] ?? '';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > now('Asia/Ho_Chi_Minh')->toDateString()) continue;
            foreach ($history ? ['SJL1L10' => 'SJC 9999'] : self::GOLD as $code => $name) {
                $q = $day['prices'][$code] ?? [];
                $sell = $this->price($q['sell'] ?? null);
                $buy = $this->price($q['buy'] ?? null);
                if ($sell && $buy) $rows[] = ['name' => $name, 'date' => $date, 'price' => $sell, 'buy' => $buy, 'zone' => 0];
            }
        }
        return ['items' => $rows, 'source' => 'https://vang.today/vi/api', 'label' => 'Vang.today', 'partial' => false,
            'note' => 'Giá bán SJC theo Vang.today. API lịch sử cung cấp tối đa 30 ngày.'];
    }

    private function coffee(): array
    {
        $items = []; $missing = 0; $started = microtime(true);
        foreach (self::COFFEE as $slug => $name) {
            if (microtime(true) - $started > 10) { $missing++; continue; }
            try { $html = $this->fetch("https://giacaphe.com/gia-ca-phe-{$slug}/"); }
            catch (\Throwable) { $missing++; continue; }
            $xpath = $this->document($html); $count = 0;
            foreach ($xpath->query('//table[contains(@class,"price-table")]//tr[td]') as $row) {
                $cells = $xpath->query('./td', $row);
                if ($cells->length < 2) continue;
                $date = $this->day(trim($cells->item(0)->textContent));
                $price = $this->price(trim($cells->item(1)->textContent));
                if (!$date || !$price) continue;
                $items[] = ['name' => $name, 'date' => $date, 'price' => $price, 'zone' => 0]; $count++;
            }
            if (!$count) {
                $date = $this->day($xpath->evaluate('string((//h1)[1])'));
                $text = trim($xpath->evaluate('string(//div[@class="_trung-binh-gia"])'));
                $price = preg_match('/^\s*([\d.,]+)/', $text, $m) ? $this->price($m[1]) : null;
                if ($date && $price) $items[] = ['name' => $name, 'date' => $date, 'price' => $price, 'zone' => 0];
                $missing++;
            }
        }
        return ['items' => $items, 'source' => 'https://giacaphe.com/gia-ca-phe-noi-dia/', 'label' => 'Giacaphe.com',
            'partial' => $missing > 0, 'note' => 'Giá khảo sát theo tỉnh, VNĐ/kg. Lịch sử theo những mốc nguồn công khai.'];
    }

    private function fuel(): array
    {
        $xpath = $this->document($this->fetch('https://webgia.com/gia-xang-dau/petrolimex/'));
        $date = $this->day($xpath->evaluate('string((//h1)[1])'));
        $items = [];
        if ($date) foreach ($xpath->query('//table[.//th[contains(.,"Vùng 1")]]//tr[th and td]') as $row) {
            $name = trim($xpath->evaluate('string(th)', $row));
            if (!preg_match('/^(Xăng|Dầu)/u', $name)) continue;
            $cells = $xpath->query('./td', $row);
            foreach ([1, 2] as $zone) {
                $price = $cells->length >= $zone ? $this->price(trim($cells->item($zone - 1)->textContent)) : null;
                if ($price) $items[] = compact('name', 'date', 'price', 'zone');
            }
        }
        return ['items' => $items, 'source' => 'https://webgia.com/gia-xang-dau/petrolimex/', 'label' => 'Webgia · Petrolimex',
            'partial' => false, 'note' => 'Giá niêm yết theo vùng, VNĐ/lít. Nguồn lịch sử chưa khả dụng; biểu đồ chỉ gồm các mốc thực đã lấy được.'];
    }

    public function get(string $kind, bool $history): array
    {
        $key = 'market.v1.'.$kind.($kind === 'gold' && $history ? '.history' : '.quotes');
        $old = Cache::get($key.'.last');
        try {
            $feed = Cache::remember($key, $kind === 'coffee' ? 60 : 600, function () use ($kind, $history, $key) {
                $data = match ($kind) { 'gold' => $this->gold($history), 'coffee' => $this->coffee(), 'fuel' => $this->fuel() };
                if (!$data['items']) throw new RuntimeException();
                $data['checked'] = now()->toIso8601String();
                Cache::put($key.'.last', $data, now()->addDays(7));
                return $data;
            });
            $feed['stale'] = false;
        } catch (\Throwable $e) {
            if (!$old) throw $e;
            $feed = $old; $feed['stale'] = true;
        }
        if ($kind === 'fuel') {
            // Public source observations only. Never invent intervening daily prices.
            $feed['items'] = Cache::lock('market.fuel.history.lock', 5)->block(2, function () use ($feed) {
                $saved = Cache::get('market.fuel.observations.v1', []);
                foreach ($feed['items'] as $p) $saved[$p['date'].'|'.$p['zone'].'|'.$p['name']] = $p;
                $since = now('Asia/Ho_Chi_Minh')->subYears(5)->toDateString();
                $saved = array_filter($saved, fn ($p) => $p['date'] >= $since);
                Cache::forever('market.fuel.observations.v1', $saved);
                return array_values($saved);
            });
        }
        usort($feed['items'], fn ($a, $b) => $b['date'] <=> $a['date']);
        if (!$history) {
            $latest = [];
            foreach ($feed['items'] as $p) {
                $id = $p['name'].'|'.$p['zone'];
                if (!isset($latest[$id])) $latest[$id] = $p;
                elseif (!isset($latest[$id]['change']) && $p['date'] < $latest[$id]['date']) $latest[$id]['change'] = $latest[$id]['price'] - $p['price'];
            }
            $feed['items'] = array_values($latest);
        }
        return $feed;
    }
}
