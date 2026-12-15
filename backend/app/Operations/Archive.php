<?php

namespace App\Operations;

use RuntimeException;
use ZipArchive;

final class Archive
{
    public const LIMIT = 536870912;

    public static function safeRoot(string $path): string
    {
        if (! is_dir($path) && ! mkdir($path, 0700, true)) {
            throw new RuntimeException('Không tạo được thư mục riêng.');
        }
        $root = realpath($path);
        $public = realpath(public_path());
        if (! $root || ! $public || str_starts_with(strtolower(str_replace('\\', '/', $root)).'/', strtolower(str_replace('\\', '/', $public)).'/')) {
            throw new RuntimeException('Không dùng thư mục public.');
        }

        return $root;
    }

    public static function pack(string $sql, string $private, string $target, array $meta, #[\SensitiveParameter] string $password): void
    {
        self::safeRoot(dirname($target));
        if (strlen($password) < 20 || is_file($target) || ! ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, true)) {
            throw new RuntimeException('Cần AES-256, mật khẩu >=20 ký tự và tên tệp mới.');
        }
        $files = ['database.sql' => $sql];
        $total = filesize($sql);
        if (is_dir($private)) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($private, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->isLink()) {
                    throw new RuntimeException('Không sao lưu symlink.');
                }
                if (! $file->isFile()) {
                    continue;
                }
                $name = 'private/'.str_replace('\\', '/', substr($file->getPathname(), strlen(rtrim($private, '/\\')) + 1));
                self::entry($name);
                $files[$name] = $file->getPathname();
                $total += $file->getSize();
            }
        }
        if ($total > self::LIMIT || count($files) > 5000) {
            throw new RuntimeException('Vượt giới hạn 512 MiB/5000 tệp.');
        }
        $zip = new ZipArchive;
        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Không tạo được archive mới.');
        }
        $zip->setPassword($password);
        $manifest = $meta + ['format' => 'nhaminh-backup-v1', 'files' => []];
        try {
            foreach ($files as $name => $path) {
                $manifest['files'][$name] = ['bytes' => filesize($path), 'sha256' => hash_file('sha256', $path)];
                if (! $zip->addFile($path, $name) || ! $zip->setEncryptionName($name, ZipArchive::EM_AES_256)) {
                    throw new RuntimeException('Không mã hóa được tệp.');
                }
            }
            if (! $zip->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)) || ! $zip->setEncryptionName('manifest.json', ZipArchive::EM_AES_256)) {
                throw new RuntimeException('Không mã hóa được manifest.');
            }
            if (! $zip->close()) {
                throw new RuntimeException('Không hoàn tất archive.');
            }
            chmod($target, 0600);
        } catch (\Throwable $e) {
            try {
                @$zip->close();
            } catch (\Throwable) {
            }
            @unlink($target);
            throw $e;
        }
    }

    private static function entry(string $name): void
    {
        if ($name === 'database.sql' || $name === 'manifest.json') {
            return;
        }
        if (! preg_match('~\\Aprivate/[A-Za-z0-9_./-]+\\z~', $name) || preg_match('~(?:^|/)\\.{1,2}(?:/|$)~', $name) || str_contains($name, '//')) {
            throw new RuntimeException('Tên entry không an toàn.');
        }
    }

    public static function unpack(string $archive, string $destination, #[\SensitiveParameter] string $password): array
    {
        if (file_exists($destination) || strlen($password) < 20) {
            throw new RuntimeException('Thư mục đích phải chưa tồn tại.');
        }
        $parent = self::safeRoot(dirname($destination));
        $zip = new ZipArchive;
        if ($zip->open($archive) !== true) {
            throw new RuntimeException('Không đọc được archive.');
        }$zip->setPassword($password);
        try {
            if ($zip->numFiles > 5001) {
                throw new RuntimeException('Quá nhiều tệp.');
            }$total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                self::entry($stat['name']);
                if (($stat['encryption_method'] ?? 0) !== ZipArchive::EM_AES_256) {
                    throw new RuntimeException('Entry chưa mã hóa.');
                }$total += $stat['size'];
                if ($total > self::LIMIT + 1048576) {
                    throw new RuntimeException('Archive quá lớn.');
                }
            }
            $json = $zip->getFromName('manifest.json');
            if ($json === false || strlen($json) > 1048576) {
                throw new RuntimeException('Sai mật khẩu hoặc manifest.');
            }
            $manifest = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
            if (($manifest['format'] ?? '') !== 'nhaminh-backup-v1' || ! is_array($manifest['files'] ?? null) || count($manifest['files']) + 1 !== $zip->numFiles || ! isset($manifest['files']['database.sql'])) {
                throw new RuntimeException('Manifest không hợp lệ.');
            }
            mkdir($destination, 0700);
            $actual = 0;
            foreach ($manifest['files'] as $name => $expected) {
                self::entry($name);
                if ($name === 'manifest.json') {
                    throw new RuntimeException('Manifest lồng.');
                }
                $input = $zip->getStream($name);
                if (! $input) {
                    throw new RuntimeException('Không giải mã được tệp.');
                }
                $path = $destination.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $name);
                if (! is_dir(dirname($path))) {
                    mkdir(dirname($path), 0700, true);
                }
                $output = fopen($path, 'xb');
                if (! $output) {
                    throw new RuntimeException('Không tạo được tệp mới.');
                }chmod($path, 0600);
                try {
                    $bytes = stream_copy_to_stream($input, $output, self::LIMIT - $actual + 1);
                    $actual += $bytes;
                    if ($actual > self::LIMIT) {
                        throw new RuntimeException('Giải nén vượt giới hạn.');
                    }
                } finally {
                    fclose($input);
                    fclose($output);
                }
                if ($bytes !== $expected['bytes'] || ! hash_equals($expected['sha256'], hash_file('sha256', $path))) {
                    throw new RuntimeException('Checksum không khớp.');
                }
            }

            return $manifest;
        } finally {
            $zip->close();
        }
    }
}
