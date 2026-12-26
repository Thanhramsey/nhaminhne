<?php

namespace Tests\Unit\Comics;

use App\Comics\Library;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class ImporterTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'comic-import-'.bin2hex(random_bytes(6));
        mkdir($this->root);
        config(['filesystems.disks.comics.root' => $this->root.'/storage']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    public function test_a_single_mobi_file_can_be_imported_as_a_named_book_series(): void
    {
        $path = $this->root.'/story.mobi';
        $this->makeMobi($path);

        $this->artisan('comics:import', [
            '--source' => $path,
            '--title' => 'Truyện cổ tích Việt Nam',
        ])->assertExitCode(0);

        $series = Library::series();
        $this->assertCount(1, $series);
        $this->assertSame('Truyện cổ tích Việt Nam', $series[0]['title']);
        $this->assertSame('Truyện cổ tích Việt Nam', $series[0]['volumes'][0]['title']);
        $this->assertSame(1, $series[0]['volumes'][0]['pages']);
    }

    public function test_a_single_image_directory_can_be_imported_as_a_volume_in_a_named_series(): void
    {
        $path = $this->root.'/tap42';
        mkdir($path);
        $image = imagecreatetruecolor(2, 2);
        imagepng($image, $path.'/page1.png');
        imagedestroy($image);

        $this->artisan('comics:import', [
            '--source' => $path,
            '--title' => 'Thần Đồng Đất Việt',
        ])->assertExitCode(0);

        $series = Library::series();
        $this->assertCount(1, $series);
        $this->assertSame('Thần Đồng Đất Việt', $series[0]['title']);
        $this->assertSame('Tập 42', $series[0]['volumes'][0]['title']);
        $this->assertSame(1, $series[0]['volumes'][0]['pages']);
    }

    private function makeMobi(string $path): void
    {
        $html = '<html><body><img recindex="1" /></body></html>';
        $record = str_repeat("\0", 278);
        foreach ([
            0 => pack('n', 1),
            4 => pack('N', strlen($html)),
            8 => pack('n', 1),
            10 => pack('n', 4096),
            12 => pack('n', 0),
            16 => 'MOBI',
            20 => pack('N', 264),
            28 => pack('N', 65001),
            36 => pack('N', 6),
            108 => pack('N', 2),
        ] as $offset => $value) {
            $record = substr_replace($record, $value, $offset, strlen($value));
        }

        $image = imagecreatetruecolor(2, 2);
        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        $database = str_repeat("\0", 78);
        $database = substr_replace($database, 'BOOKMOBI', 60, 8);
        $database = substr_replace($database, pack('n', 3), 76, 2);
        $firstRecord = strlen($database) + 24;
        $secondRecord = $firstRecord + strlen($record);
        $thirdRecord = $secondRecord + strlen($html);
        $directory = pack('N', $firstRecord).str_repeat("\0", 4)
            .pack('N', $secondRecord).str_repeat("\0", 4)
            .pack('N', $thirdRecord).str_repeat("\0", 4);
        file_put_contents($path, $database.$directory.$record.$html.$png);
    }
}
