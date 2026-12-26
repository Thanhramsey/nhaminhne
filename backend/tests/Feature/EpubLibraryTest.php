<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class EpubLibraryTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'epub-api-'.bin2hex(random_bytes(6));
        config(['filesystems.disks.novels.root' => $this->root]);
        Storage::forgetDisk('novels');
        Storage::disk('novels')->put('catalog.json', json_encode([
            ['slug' => 'sample-book', 'title' => 'Sách thử', 'author' => 'Tác giả', 'language' => 'vi', 'chapter_count' => 1],
        ], JSON_UNESCAPED_UNICODE));
        Storage::disk('novels')->put('sample-book/book.json', json_encode(['chapter_count' => 1]));
        Storage::disk('novels')->put('sample-book/chapters/0001.json', json_encode(['title' => 'Phần 1', 'lines' => ['Nội dung giả.']], JSON_UNESCAPED_UNICODE));
    }

    protected function tearDown(): void
    {
        Storage::forgetDisk('novels');
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    public function test_catalog_and_chapters_require_authentication_and_are_not_cached(): void
    {
        $this->getJson('/api/v1/reader/books')->assertUnauthorized();
        $this->getJson('/api/v1/reader/books/sample-book/chapters/1')->assertUnauthorized();

        auth()->forgetGuards();
        $this->actingAs(User::findOrFail(1), 'web');
        $this->getJson('/api/v1/reader/books')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('books.0.slug', 'sample-book');
        $this->getJson('/api/v1/reader/books/sample-book/chapters/1')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('lines.0', 'Nội dung giả.');
        $this->getJson('/api/v1/reader/books/sample-book/chapters/2')->assertNotFound();
        $this->getJson('/api/v1/reader/books/not_a_slug/chapters/1')->assertNotFound();
    }
}
