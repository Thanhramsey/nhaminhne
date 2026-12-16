<?php

namespace Tests\Feature;

use App\Operations\Archive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_headers_and_secret_free_checks(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Cache-Control', 'no-store, private');
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertHeader('Cache-Control', 'no-store, private');
        $this->artisan('ops:check')->assertExitCode(1);
        $this->assertFalse(config('filesystems.disks.local.serve'));
        $this->withHeaders(['Origin' => 'https://example.invalid'])->getJson('/api/v1/health')->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_aes_round_trip_password_and_existing_destination(): void
    {
        $base = storage_path('framework/testing/ops-'.Str::random(12));
        mkdir($base, 0700, true);
        mkdir($base.'/private', 0700);
        file_put_contents($base.'/database.sql', 'CREATE TABLE demo (id INT);');
        file_put_contents($base.'/private/demo.txt', 'private demo');
        $password = Str::random(32);
        try {
            Archive::pack($base.'/database.sql', $base.'/private', $base.'/backup.zip', ['tables' => []], $password);
            $zip = new ZipArchive;
            $zip->open($base.'/backup.zip');
            $this->assertSame(ZipArchive::EM_AES_256, $zip->statName('database.sql')['encryption_method']);
            $this->assertFalse($zip->getFromName('database.sql'));
            $zip->close();
            $bad = false;
            try {
                Archive::unpack($base.'/backup.zip', $base.'/bad', Str::random(32));
            } catch (\Throwable) {
                $bad = true;
            }$this->assertTrue($bad);
            $this->assertDirectoryDoesNotExist($base.'/bad');
            $manifest = Archive::unpack($base.'/backup.zip', $base.'/restore', $password);
            $this->assertSame('nhaminh-backup-v1', $manifest['format']);
            $this->assertSame('private demo', file_get_contents($base.'/restore/private/demo.txt'));
            $bad = false;
            try {
                Archive::unpack($base.'/backup.zip', $base.'/restore', $password);
            } catch (\Throwable) {
                $bad = true;
            }$this->assertTrue($bad);
            $this->assertSame('private demo', file_get_contents($base.'/restore/private/demo.txt'));
        } finally {
            File::deleteDirectory($base);
        }
    }

    public function test_archive_traversal_is_rejected(): void
    {
        $base = storage_path('framework/testing/ops-'.Str::random(12));
        mkdir($base, 0700, true);
        $password = Str::random(32);
        $zip = new ZipArchive;
        $zip->open($base.'/bad.zip', ZipArchive::CREATE);
        $zip->setPassword($password);
        $zip->addFromString('../escape.txt', 'demo');
        $zip->setEncryptionName('../escape.txt', ZipArchive::EM_AES_256);
        $zip->close();
        try {
            $bad = false;
            try {
                Archive::unpack($base.'/bad.zip', $base.'/restore', $password);
            } catch (\Throwable) {
                $bad = true;
            }$this->assertTrue($bad);
            $this->assertFileDoesNotExist($base.'/escape.txt');
        } finally {
            File::deleteDirectory($base);
        }
    }

    public function test_database_errors_do_not_expose_or_log_query_contents(): void
    {
        Log::spy();
        Route::get('/api/v1/ops-test-error', fn () => DB::select('SELECT ? FROM missing_demo_table', ['private-marker-demo']));
        $response = $this->getJson('/api/v1/ops-test-error')->assertStatus(503)->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringNotContainsString('private-marker-demo', $response->getContent());
        Log::shouldHaveReceived('error')->with('database_operation_failed', \Mockery::on(fn ($context) => count($context) === 1 && isset($context['sqlstate'])))->once();
    }

    public function test_rehearsal_fixtures_refuse_the_application_connection_before_any_write(): void
    {
        require_once base_path('tools/rehearsal-fixtures.php');
        try {
            \RehearsalFixtures::seed(storage_path('framework/testing/refused-fixtures'), 1);
            $this->fail('Expected fixture schema guard');
        } catch (\RuntimeException $e) {
            $this->assertSame('fixture schema', $e->getMessage());
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('child_profiles', 0);
        $this->assertDirectoryDoesNotExist(storage_path('framework/testing/refused-fixtures'));
    }
}
