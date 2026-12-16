<?php

use App\Finance\InstallmentSchedule;
use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Synthetic fixtures for the isolated M8 schema only; never application data. */
final class RehearsalFixtures
{
    public static function seed(string $private, int $book): array
    {
        if (! preg_match('/\Anhaminh_m8_[a-f0-9]{12}\z/', DB::connection()->getDatabaseName())) {
            throw new RuntimeException('fixture schema');
        }
        $time = ['created_at' => now(), 'updated_at' => now()];
        $user = User::findOrFail(1);
        $user->national_id = '000000000001'; // Deliberately synthetic identifier.
        $user->nickname = 'DEMO A';
        $user->avatar_path = 'avatars/'.Str::uuid().'.jpg';
        $user->save();
        if (DB::table('users')->where('id', 1)->value('national_id') === $user->national_id) {
            throw new RuntimeException('fixture encryption');
        }
        mkdir($private.'/avatars', 0700, true);
        $image = imagecreatetruecolor(32, 32);
        imagefill($image, 0, 0, imagecolorallocate($image, 20, 120, 100));
        imagejpeg($image, $private.'/'.$user->avatar_path, 85);
        imagedestroy($image);
        DB::table('tool_records')->insert(['module' => 'people', 'family_group_id' => 1, 'created_by' => 1, 'linked_user_id' => 1, 'name' => 'DEMO person', 'details' => '{}'] + $time);
        DB::table('profile_family_shares')->insert(['family_group_id' => 1, 'user_id' => 1, 'show_birth' => false, 'show_gender' => false, 'show_nickname' => true, 'show_avatar' => false] + $time);
        $vehicle = DB::table('tool_records')->insertGetId(['module' => 'vehicles', 'household_id' => 1, 'created_by' => 1, 'name' => 'DEMO vehicle', 'vehicle_type' => 'car', 'license_plate' => '00A00001', 'details' => '{}'] + $time);
        $child = DB::table('child_profiles')->insertGetId(['owner_user_id' => 1, 'name' => 'DEMO child A', 'birth_on' => '2025-01-01', 'version' => 2] + $time);
        $hidden = DB::table('child_profiles')->insertGetId(['owner_user_id' => 3, 'name' => 'DEMO private child C', 'birth_on' => '2025-01-01'] + $time);
        DB::table('child_household_shares')->insert(['child_id' => $child, 'owner_user_id' => 1, 'household_id' => 1] + $time);
        DB::table('child_editors')->insert(['child_id' => $child, 'user_id' => 2, 'household_id' => 1] + $time);
        DB::table('child_records')->insert(['child_id' => $child, 'kind' => 'growth', 'status' => 'done', 'recorded_on' => '2025-01-02', 'title' => 'DEMO entry', 'height_cm' => '51.0'] + $time);
        $contract = DB::table('installment_contracts')->insertGetId(['book_id' => $book, 'created_by' => 1, 'name' => 'DEMO installment', 'principal' => 1000000, 'total' => 1000000, 'terms' => 3, 'first_due_on' => '2026-01-31', 'version' => 2] + $time);
        $periods = [];
        foreach (InstallmentSchedule::make(1000000, 3, '2026-01-31') as $period) {
            $periods[] = DB::table('installment_periods')->insertGetId(['book_id' => $book, 'contract_id' => $contract] + $period);
        }
        DB::table('installment_payments')->insert(['book_id' => $book, 'contract_id' => $contract, 'period_id' => $periods[0], 'created_by' => 1, 'amount' => 333333, 'paid_on' => null, 'request_id' => (string) Str::uuid()] + $time);

        return compact('child', 'hidden', 'contract', 'periods', 'vehicle') + ['avatar_path' => $user->avatar_path, 'avatar_sha256' => hash_file('sha256', $private.'/'.$user->avatar_path)];
    }

    private static function login(Client $client, string $email, #[SensitiveParameter] string $password): void
    {
        $client->get('/sanctum/csrf-cookie');
        $token = $client->getConfig('cookies')->getCookieByName('XSRF-TOKEN')?->getValue();
        if (! $token || $client->post('/api/v1/login', ['headers' => ['X-XSRF-TOKEN' => urldecode($token)], 'json' => compact('email', 'password')])->getStatusCode() !== 200) {
            throw new RuntimeException('fixture login');
        }
    }

    private static function write(Client $client, string $method, string $url, array $data): int
    {
        $token = $client->getConfig('cookies')->getCookieByName('XSRF-TOKEN')?->getValue();

        return $client->request($method, $url, ['headers' => ['X-XSRF-TOKEN' => urldecode($token ?? '')], 'json' => $data])->getStatusCode();
    }

    public static function verify(Client $a, Client $b, array $ids, #[SensitiveParameter] string $passwordB): array
    {
        self::login($b, 'b@example.test', $passwordB);
        $profile = json_decode((string) $a->get('/api/v1/me')->getBody(), true);
        if (($profile['user']['national_id_masked'] ?? null) !== '••••••••0001' || str_contains(json_encode($profile), '000000000001')) {
            throw new RuntimeException('restored encrypted profile');
        }
        $avatar = $a->get('/api/v1/me/avatar');
        if ($avatar->getStatusCode() !== 200 || hash('sha256', (string) $avatar->getBody()) !== $ids['avatar_sha256'] || $b->get('/api/v1/profile-avatars/1?family=1')->getStatusCode() !== 404) {
            throw new RuntimeException('restored private avatar');
        }
        $sharing = json_decode((string) $a->get('/api/v1/me/profile-sharing')->getBody(), true);
        if (($sharing['items'][0]['show_avatar'] ?? null) !== false || ($sharing['items'][0]['show_nickname'] ?? null) !== true) {
            throw new RuntimeException('restored consent');
        }
        $childUrl = '/api/v1/children/'.$ids['child'];
        $child = json_decode((string) $b->get($childUrl.'/records?household=1')->getBody(), true);
        if (($child['child']['can_manage'] ?? null) !== false || count($child['items'] ?? []) !== 1 || $b->get('/api/v1/children/'.$ids['hidden'].'/records')->getStatusCode() !== 404) {
            throw new RuntimeException('restored child access');
        }
        if (($child['child']['can_edit_records'] ?? null) !== true || self::write($b, 'POST', $childUrl.'/records', ['version' => 2, 'kind' => 'milestone', 'status' => 'done', 'recorded_on' => '2025-01-03', 'title' => 'DEMO co-parent entry']) !== 204) {
            throw new RuntimeException('restored child editor');
        }
        $update = ['name' => 'DEMO child A', 'birth_on' => '2025-01-01', 'shared_household_id' => null, 'version' => 3];
        if (self::write($b, 'PUT', $childUrl, $update) !== 403 || self::write($a, 'PUT', $childUrl, $update) !== 204 || $b->get($childUrl.'/records')->getStatusCode() !== 404) {
            throw new RuntimeException('restored child revoke');
        }
        $vehicleUrl = '/api/v1/tools/household/1/vehicles/'.$ids['vehicle'];
        $vehicle = json_decode((string) $a->get($vehicleUrl)->getBody(), true);
        if (($vehicle['record']['vehicle_type'] ?? null) !== 'car' || ($vehicle['record']['license_plate'] ?? null) !== '00A00001' || self::write($b, 'PUT', $vehicleUrl, ['version' => 1, 'name' => 'DEMO vehicle', 'details' => [], 'license_plate' => null]) !== 403) {
            throw new RuntimeException('restored vehicle metadata');
        }
        $root = '/api/v1/installments/personal/1';
        $state = json_decode((string) $a->get($root.'?month=2026-01')->getBody(), true);
        if (($state['summary']['undated'] ?? null) !== '333333' || ($state['summary']['actual'] ?? null) !== '0' || $b->get($root.'/'.$ids['contract'])->getStatusCode() !== 404) {
            throw new RuntimeException('restored installment history');
        }
        $payload = ['request_id' => (string) Str::uuid(), 'paid_on' => '2026-02-10', 'items' => array_map(fn ($id) => ['contract_id' => $ids['contract'], 'period_id' => $id, 'version' => 2], array_slice($ids['periods'], 1))];
        if (self::write($a, 'POST', $root.'/payments/batch', $payload) !== 204 || self::write($a, 'POST', $root.'/payments/batch', $payload) !== 409) {
            throw new RuntimeException('restored installment batch');
        }
        $state = json_decode((string) $a->get($root.'?month=2026-02')->getBody(), true);
        if (($state['items'][0]['remaining'] ?? null) !== '0' || ($state['summary']['actual'] ?? null) !== '666667' || ($state['summary']['undated'] ?? null) !== '333333') {
            throw new RuntimeException('restored installment totals');
        }

        return ['encrypted_profile' => true, 'avatar_file_and_privacy' => true, 'profile_consent' => true, 'child_sharing_and_revoke' => true, 'child_editor_after_restore' => true, 'vehicle_metadata_and_scope' => true, 'installment_undated_history' => true, 'installment_batch_and_retry' => true];
    }
}
