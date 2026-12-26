<?php

namespace Tests\Unit\Comics;

use App\Comics\Library;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class LibraryTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'comics-library-'.bin2hex(random_bytes(6));
        mkdir($this->root);
        config(['filesystems.disks.comics.root' => $this->root]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    public function test_catalog_segments_share_source_pages_and_map_old_progress(): void
    {
        $source = $this->root.'/black-jack/black-jack-1';
        mkdir($source, 0777, true);
        file_put_contents($source.'/manifest.json', json_encode([
            'title' => 'Tập 1',
            'version' => 'source-version',
            'direction' => 'ltr',
            'pages' => [[1, 2], [3, 4], [5, 6], [7, 8], [9, 10]],
        ]));
        file_put_contents($source.'/0003.webp', 'fake image');
        file_put_contents($this->root.'/black-jack/series.json', json_encode([
            'title' => 'Black Jack',
            'volumes' => [
                ['slug' => 'black-jack-volume-1', 'title' => 'Tập 1', 'source' => 'black-jack-1', 'start_page' => 3, 'end_page' => 5],
                ['slug' => 'source-1-unclassified', 'title' => 'Chưa phân loại', 'source' => 'black-jack-1', 'start_page' => 1, 'end_page' => 2],
            ],
        ]));

        $catalog = Library::series();
        $this->assertCount(1, $catalog);
        $this->assertCount(2, $catalog[0]['volumes']);
        $catalogVolume = array_values(array_filter(
            $catalog[0]['volumes'],
            fn (array $entry) => $entry['slug'] === 'black-jack-volume-1',
        ))[0];
        $this->assertSame(3, $catalogVolume['pages']);
        $this->assertNull(Library::volume('black-jack', 'black-jack-1'));

        $volume = Library::volume('black-jack', 'black-jack-volume-1');
        $this->assertSame([[5, 6], [7, 8], [9, 10]], $volume['pages']);
        $this->assertNotSame('source-version', $volume['version']);
        $this->assertSame($source.'/0003.webp', Library::pageFile('black-jack', 'black-jack-volume-1', 1));
        $this->assertNull(Library::pageFile('black-jack', 'black-jack-volume-1', 4));
        $this->assertSame(
            ['volume' => 'black-jack-volume-1', 'page' => 2],
            Library::mapProgress('black-jack', 'black-jack-1', 4),
        );
    }
}
