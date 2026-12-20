<?php

namespace App\Reminders;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class FootballFeed
{
    private const LEAGUES = [
        'epl' => ['bong-da-anh', 1],
        'ucl' => ['bong-da-chau-au', 7],
        'vleague' => ['vleague', 25],
    ];

    public function get(string $league, string $view): array
    {
        [$path, $id] = self::LEAGUES[$league];
        $page = match ($view) {
            'fixtures' => 'lich-thi-dau',
            'results' => 'ket-qua',
            'standings' => 'bang-xep-hang',
        };
        $url = "https://bongda24h.vn/{$path}/{$page}-{$id}.html";
        $data = Cache::remember("football.v4.{$league}.{$view}", 180, function () use ($url, $view) {
            $response = Http::connectTimeout(4)->timeout(9)->withoutRedirecting()->get($url);
            if (!$response->ok() || strlen($response->body()) > 3000000) {
                throw new RuntimeException();
            }
            $doc = new DOMDocument();
            $doc->loadHTML('<?xml encoding="UTF-8">'.$response->body(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($doc);
            $items = $view === 'standings' ? $this->standings($xpath) : $this->matches($xpath, $view === 'fixtures');

            return ['items' => $items, 'source' => $url, 'checked' => now('Asia/Ho_Chi_Minh')->format('H:i d/m/Y')];
        });

        if ($view === 'fixtures') {
            $now = now()->timestamp;
            $data['items'] = array_values(array_filter($data['items'], static fn ($game) => $game['kickoff'] > $now));
        }

        return $data;
    }

    public function detail(string $league, int $id): ?array
    {
        // Resolve the remote URL only from the league feed, never from a client URL.
        $match = null;
        foreach (['results', 'fixtures'] as $view) {
            foreach ($this->get($league, $view)['items'] as $item) {
                if (str_ends_with($item['report'] ?? '', "-{$id}.html")) {
                    $match = $item;
                    break 2;
                }
            }
        }
        if (!$match) return null;

        return Cache::remember("football.detail.v1.{$league}.{$id}", 180, function () use ($match) {
            $response = Http::connectTimeout(4)->timeout(9)->withoutRedirecting()->get($match['report']);
            if (!$response->ok() || strlen($response->body()) > 3000000) throw new RuntimeException();
            $doc = new DOMDocument();
            $doc->loadHTML('<?xml encoding="UTF-8">'.$response->body(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($doc);
            $goals = [];
            foreach ($xpath->query('//*[@id="sec1"]//div[contains(concat(" ",normalize-space(@class)," ")," item_cell ")]') as $row) {
                $read = static fn (string $expr) => trim($xpath->evaluate("string(.//{$expr})", $row));
                $icon = basename(parse_url($read('img/@src'), PHP_URL_PATH) ?? '');
                if (!in_array($icon, ['goal.png', 'penalty.png', 'own_goal.png', 'own-goal.png'], true)) continue;
                $minute = preg_replace('/[\s\'’′]+/u', '', $read('div[contains(@class,"time_cell1")]'));
                if (!preg_match('/^\d{1,3}(?:\+\d{1,2})?$/', $minute)) continue;
                $text = $read('div[contains(@class,"text_cell")]');
                if (!$text || mb_strlen($text) > 250) continue;
                $assist = null;
                if (preg_match('/^(.*?)\s*\(Kiến tạo:\s*(.*?)\)$/u', $text, $m)) {
                    $text = trim($m[1]);
                    $assist = trim($m[2]);
                }
                $goals[] = [
                    'player' => $text, 'assist' => $assist, 'minute' => $minute,
                    'side' => $xpath->evaluate('count(ancestor::td[1]/preceding-sibling::td)', $row) == 0 ? 'home' : 'away',
                    'kind' => str_contains($icon, 'own') ? 'own_goal' : ($icon === 'penalty.png' ? 'penalty' : 'goal'),
                ];
            }
            $players = [];
            foreach ($xpath->query('//div[@class="box-kqbd24h"]/div[@class="team"]') as $i => $team) {
                if ($i > 1) break;
                foreach ($xpath->query('.//div[@class="team-player"]', $team) as $player) {
                    $name = trim($xpath->evaluate('string(.//div[@class="text-name"])', $player));
                    $number = trim($xpath->evaluate('string(.//div[@class="team-number"])', $player));
                    if (!$name || mb_strlen($name) > 100) continue;
                    $players[] = ['name' => $name, 'number' => preg_match('/^\d{1,3}$/', $number) ? $number : null,
                        'side' => $i === 0 ? 'home' : 'away', 'rating' => null];
                }
            }

            return ['goals' => $goals, 'players' => $players, 'ratingsAvailable' => false,
                'source' => $match['report']];
        });
    }

    private function logo(string $url): ?string
    {
        return preg_match('~^https://static\.bongda24h\.vn/Medias/icon/[\w./%-]+\.(?:png|jpe?g|webp)$~iD', $url)
            ? $url : null;
    }

    private function clubId(string $href): ?int
    {
        return preg_match('~\/clubs\/[^/?]+-(\d+)\.html~', $href, $m) ? (int) $m[1] : null;
    }

    private function matches(DOMXPath $xpath, bool $upcoming): array
    {
        $rows = $xpath->query('//*[@id="ltd_byleague"]//div[@class="football-match"]');
        if (!$rows->length) throw new RuntimeException();
        $matches = [];
        foreach ($rows as $row) {
            $read = static fn (string $expr) => trim($xpath->evaluate("string(.//{$expr})", $row));
            $status = $read('span[@class="time"]');
            $score = $read('span[@class="soccer-scores"]');
            if ($upcoming) {
                if (strtolower($score) !== 'vs' || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $status)) continue;
            } elseif (!in_array($status, ['FT', 'AET', 'PEN'], true)) continue;
            $home = $read('a[contains(@class,"club1")]/@title');
            $away = $read('a[contains(@class,"club2")]/@title');
            $date = $read('span[@class="date"]');
            $round = $read('span[contains(@class,"vongbang")]/@title');
            if (!$home || !$away || !preg_match('~^\d{1,2}/\d{1,2}$~', $date)) {
                throw new RuntimeException();
            }
            $link = $read('a[@class="btn-f-more"]/@href');
            $pair = static fn (string $value) => preg_match('/(\d{1,2})\s*-\s*(\d{1,2})$/', $value, $m) ? "$m[1] – $m[2]" : null;
            $game = compact('home', 'away', 'date', 'round') + [
                'half' => $pair($read('span[span[@title="Tỷ số hiệp 1"]]')),
                'corners' => $pair($read('span[contains(@class,"ic-pgoc")]')),
                'report' => preg_match('~^/truc-tiep-ket-qua/[a-z0-9-]+-\d+\.html$~iD', $link) ? 'https://bongda24h.vn'.$link : null,
                'homeId' => $this->clubId($read('a[contains(@class,"club1")]/@href')),
                'awayId' => $this->clubId($read('a[contains(@class,"club2")]/@href')),
                'homeLogo' => $this->logo($read('a[contains(@class,"club1")]//img/@data-src')),
                'awayLogo' => $this->logo($read('a[contains(@class,"club2")]//img/@data-src')),
            ];
            if ($upcoming) {
                // The date beside the teams omits the year, even for January fixtures in December.
                $heading = trim($xpath->evaluate('string(preceding::h3[@class="fhead-left"][1])', $row));
                preg_match('~(\d{1,2}/\d{1,2})/(\d{4})$~', $heading, $parts);
                $year = ($parts[1] ?? '') === $date ? $parts[2] : now('Asia/Ho_Chi_Minh')->year;
                $start = \DateTimeImmutable::createFromFormat('!d/m/Y H:i', "$date/$year $status", new \DateTimeZone('Asia/Ho_Chi_Minh'));
                if (!$start || $start->format('d/m/Y') !== "$date/$year") continue;
                $game['date'] = $start->format('d/m/Y');
                $matches[] = $game + ['time' => $status, 'kickoff' => $start->getTimestamp()];
                continue;
            }
            if (!preg_match('/^(\d{1,2})\s*[-:]\s*(\d{1,2})$/', $score, $goals)) throw new RuntimeException();
            $matches[] = $game + [
                'status' => $status,
                'homeGoals' => (int) $goals[1], 'awayGoals' => (int) $goals[2],
            ];
        }

        if ($upcoming) usort($matches, static fn ($a, $b) => $a['kickoff'] <=> $b['kickoff']);
        return $matches;
    }

    private function standings(DOMXPath $xpath): array
    {
        $teams = [];
        foreach ($xpath->query('(//table[@class="table-bxh"])[1]//tr[td]') as $row) {
            $cells = $xpath->query('./td', $row);
            if ($cells->length < 8) continue;
            $team = ['name' => trim($cells->item(1)->textContent)];
            $team['clubId'] = $this->clubId($xpath->evaluate('string(.//a/@href)', $cells->item(1)));
            $team['logo'] = $this->logo(trim($xpath->evaluate('string(.//img/@src)', $cells->item(1))));
            foreach ([0 => 'rank', 2 => 'played', 'won', 'drawn', 'lost', 'difference', 'points'] as $i => $key) {
                $value = trim($cells->item($i)->textContent);
                if (!preg_match('/^[+-]?\d{1,3}$/', $value)) throw new RuntimeException();
                $team[$key] = (int) $value;
            }
            if (!$team['name']) throw new RuntimeException();
            $teams[] = $team;
        }
        if (!$teams) throw new RuntimeException();

        return $teams;
    }
}
