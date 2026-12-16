<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tool_records', function (Blueprint $t) {
            $t->enum('vehicle_type', ['car', 'motorcycle', 'electric_motorcycle'])->nullable();
            $t->string('license_plate', 20)->nullable();
            $t->unique(['household_id', 'license_plate'], 'household_vehicle_plate');
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE tool_records ADD CONSTRAINT tool_vehicle_metadata CHECK (module = 'vehicles' OR (vehicle_type IS NULL AND license_plate IS NULL))");
        }
    }

    public function down(): void
    {
        if (DB::table('tool_records')->whereNotNull('vehicle_type')->orWhereNotNull('license_plate')->exists()) {
            throw new RuntimeException('Không rollback khi còn metadata xe; cần quy trình bảo toàn dữ liệu riêng.');
        }
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tool_records DROP CHECK tool_vehicle_metadata');
        }
        Schema::table('tool_records', function (Blueprint $t) {
            $t->dropUnique('household_vehicle_plate');
            $t->dropColumn(['vehicle_type', 'license_plate']);
        });
    }
};
