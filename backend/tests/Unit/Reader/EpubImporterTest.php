<?php

namespace Tests\Unit\Reader;

use App\Reader\EpubImporter;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

final class EpubImporterTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'epub-reader-'.bin2hex(random_bytes(6));
        mkdir($this->root);
        config(['filesystems.disks.novels.root' => $this->root.'/private']);
        Storage::forgetDisk('novels');
    }

    protected function tearDown(): void
    {
        Storage::forgetDisk('novels');
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    public function test_parses_spine_order_and_extracts_plain_text_only(): void
    {
        $path = $this->makeEpub();

        $book = EpubImporter::parse($path);

        $this->assertSame('Sách thử', $book['title']);
        $this->assertSame('Tác giả thử', $book['author']);
        $this->assertSame(['Đầu tiên', 'Sau đó'], array_column($book['chapters'], 'title'));
        $this->assertSame(['Xin chào & bạn.'], $book['chapters'][0]['lines']);
        $this->assertStringNotContainsString('secret script', json_encode($book));
    }

    public function test_rejects_epub_paths_that_escape_the_archive(): void
    {
        $path = $this->makeEpub('../../outside.xhtml');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('vượt khỏi gói');
        EpubImporter::parse($path);
    }

    public function test_import_writes_metadata_and_chapters_to_private_storage(): void
    {
        $path = $this->makeEpub();

        $book = (new EpubImporter)->import($path);
        $stored = Storage::disk('novels')->get($book['slug'].'/chapters/0001.json');

        $this->assertSame(2, $book['chapter_count']);
        $this->assertStringContainsString('Xin chào & bạn.', $stored);
        $this->assertFileExists(Storage::disk('novels')->path($book['slug'].'/book.json'));
    }

    private function makeEpub(string $firstHref = 'chapter-1.xhtml'): string
    {
        $path = $this->root.'/sample.epub';
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('META-INF/container.xml', '<container><rootfiles><rootfile full-path="OPS/package.opf"/></rootfiles></container>');
        $zip->addFromString('OPS/package.opf', '<package><metadata><title>Sách thử</title><creator>Tác giả thử</creator><language>vi</language></metadata><manifest><item id="first" href="'.$firstHref.'" media-type="application/xhtml+xml"/><item id="second" href="chapter-2.xhtml" media-type="application/xhtml+xml"/></manifest><spine><itemref idref="first"/><itemref idref="second"/></spine></package>');
        $zip->addFromString('OPS/chapter-1.xhtml', '<html xmlns="http://www.w3.org/1999/xhtml"><head><script>secret script</script></head><body><h1>Đầu tiên</h1><p>Xin chào &amp; bạn.</p></body></html>');
        $zip->addFromString('OPS/chapter-2.xhtml', '<html xmlns="http://www.w3.org/1999/xhtml"><body><h1>Sau đó</h1><p>Đoạn hai.</p></body></html>');
        $zip->close();

        return $path;
    }

}
