<?php

namespace App\Comics;

use RuntimeException;

// Minimal MOBI 6 reader: page images in reading order, without external tools.
final class Mobi
{
    private $file;

    private array $offsets = [];

    public function __construct(string $path)
    {
        $this->file = fopen($path, 'rb') ?: throw new RuntimeException('Không mở được tệp.');
        $header = (string) fread($this->file, 78);
        if (strlen($header) < 78 || substr($header, 60, 8) !== 'BOOKMOBI') {
            throw new RuntimeException('Không phải tệp MOBI.');
        }
        $count = unpack('n', $header, 76)[1];
        $table = (string) fread($this->file, 8 * $count);
        for ($i = 0; $i < $count; $i++) {
            $this->offsets[] = unpack('N', $table, 8 * $i)[1];
        }
        $this->offsets[] = fstat($this->file)['size'];
    }

    public function __destruct()
    {
        if (is_resource($this->file)) {
            fclose($this->file);
        }
    }

    public function record(int $index, ?int $length = null): string
    {
        $size = $this->offsets[$index + 1] - $this->offsets[$index];
        fseek($this->file, $this->offsets[$index]);

        return (string) fread($this->file, max(1, min($size, $length ?? $size)));
    }

    /** @return list<int> record numbers of the page images */
    public function pages(): array
    {
        $head = $this->record(0);
        if (unpack('n', $head, 12)[1] !== 0) {
            throw new RuntimeException('Tệp có khóa DRM, không nhập được.');
        }
        $compression = unpack('n', $head, 0)[1];
        $textRecords = unpack('n', $head, 8)[1];
        $headerLength = unpack('N', $head, 20)[1];
        $firstImage = unpack('N', $head, 108)[1];

        $images = [];
        for ($i = $firstImage, $last = count($this->offsets) - 1; $i < $last; $i++) {
            $magic = $this->record($i, 8);
            if ($magic === 'BOUNDARY') {
                break;
            }
            if (str_starts_with($magic, "\xFF\xD8") || str_starts_with($magic, "\x89PNG") || str_starts_with($magic, 'GIF8')) {
                $images[$i - $firstImage + 1] = $i;
            }
        }

        // The HTML lists pages in order and leaves out the cover copy and thumbnail.
        if ($compression === 1 || $compression === 2) {
            $flags = $headerLength >= 228 ? unpack('n', $head, 242)[1] : 0;
            $html = '';
            for ($i = 1; $i <= $textRecords; $i++) {
                $data = $this->trim($this->record($i), $flags);
                $html .= $compression === 2 ? $this->inflate($data) : $data;
            }
            preg_match_all('/recindex=["\']?(\d+)/', $html, $matches);
            $pages = [];
            foreach ($matches[1] as $ref) {
                if (isset($images[(int) $ref])) {
                    $pages[] = $images[(int) $ref];
                }
            }
            if ($pages) {
                return $pages;
            }
        }

        return array_values($images);
    }

    // Removes the trailing entries appended to each text record.
    private function trim(string $data, int $flags): string
    {
        for ($bit = 15; $bit > 0; $bit--) {
            if (! ($flags & (1 << $bit))) {
                continue;
            }
            $size = 0;
            for ($k = 1, $shift = 0; $k <= 4 && $k <= strlen($data); $k++, $shift += 7) {
                $byte = ord($data[strlen($data) - $k]);
                $size |= ($byte & 0x7F) << $shift;
                if ($byte & 0x80) {
                    break;
                }
            }
            $data = substr($data, 0, max(0, strlen($data) - $size));
        }
        if (($flags & 1) && $data !== '') {
            $data = substr($data, 0, max(0, strlen($data) - ((ord($data[strlen($data) - 1]) & 3) + 1)));
        }

        return $data;
    }

    // PalmDoc LZ77 decompression.
    private function inflate(string $data): string
    {
        $out = '';
        for ($i = 0, $n = strlen($data); $i < $n;) {
            $c = ord($data[$i++]);
            if ($c >= 1 && $c <= 8) {
                $out .= substr($data, $i, $c);
                $i += $c;
            } elseif ($c < 0x80) {
                $out .= chr($c);
            } elseif ($c >= 0xC0) {
                $out .= ' '.chr($c ^ 0x80);
            } elseif ($i < $n) {
                $pair = ($c << 8) | ord($data[$i++]);
                $distance = ($pair >> 3) & 0x7FF;
                for ($k = ($pair & 7) + 3; $k > 0 && $distance > 0 && $distance <= strlen($out); $k--) {
                    $out .= $out[strlen($out) - $distance];
                }
            }
        }

        return $out;
    }
}
