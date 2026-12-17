<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing') || User::exists() || DB::table('households')->exists() || DB::table('family_groups')->exists()) {
            return;
        }
        DB::transaction(function () {
            $users = [];
            foreach (['a', 'b', 'c'] as $key) {
                $password = Str::random(24);
                $users[] = User::create(['name' => 'Bạn '.strtoupper($key), 'username' => 'demo_'.$key, 'email' => $key.'@example.test', 'password' => $password]);
                if (app()->isLocal()) {
                    $this->command?->line('demo_'.$key.'  '.$password);
                }
            }
            foreach (['Nhà Mây', 'Nhà Nắng', 'Nhà Lá', 'Đại gia đình Mùa Xuân'] as $i => $name) {
                $type = $i === 3 ? 'family_group' : 'household';
                $times = ['created_at' => now(), 'updated_at' => now()];
                $id = DB::table($type.'s')->insertGetId(['name' => $name] + $times);
                foreach ([['owner', 'member'], [null, 'owner', 'viewer'], ['viewer', null, 'owner'], ['owner', 'member', 'viewer']][$i] as $j => $role) {
                    if ($role) {
                        DB::table($type.'_members')->insert([$type.'_id' => $id, 'user_id' => $users[$j]->id, 'role' => $role] + $times);
                    }
                }
            }
        });
    }
}
