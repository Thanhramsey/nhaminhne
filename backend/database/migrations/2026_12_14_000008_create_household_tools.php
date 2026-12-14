<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tool_records', function (Blueprint $t) {
            $t->id();
            $t->enum('module', ['people', 'assets', 'vehicles', 'bills']);
            $t->foreignId('owner_user_id')->nullable()->constrained('users');
            $t->foreignId('household_id')->nullable()->constrained();
            $t->foreignId('family_group_id')->nullable()->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->string('name', 100);
            $t->json('details');
            $t->foreignId('event_id')->nullable()->unique()->constrained('events')->nullOnDelete();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            foreach (['owner_user_id', 'household_id', 'family_group_id'] as $key) {
                $t->index([$key, 'module', 'id']);
            }
        });
        Schema::create('family_relationships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('family_group_id')->constrained();
            $t->foreignId('from_person_id')->constrained('tool_records')->cascadeOnDelete();
            $t->foreignId('to_person_id')->constrained('tool_records')->cascadeOnDelete();
            $t->enum('kind', ['parent', 'spouse']);
            $t->unique(['from_person_id', 'to_person_id', 'kind']);
            $t->timestamps();
        });
        Schema::create('tool_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tool_record_id')->constrained()->cascadeOnDelete();
            $t->foreignId('created_by')->constrained('users');
            $t->date('day');
            $t->enum('kind', ['fuel', 'repair', 'maintenance', 'payment']);
            $t->unsignedBigInteger('amount');
            $t->unsignedInteger('odo')->nullable();
            $t->unsignedInteger('millilitres')->nullable();
            $t->boolean('full')->default(false);
            $t->string('note', 240)->nullable();
            $t->uuid('request_id')->unique();
            $t->timestamps();
            $t->index(['tool_record_id', 'day', 'id']);
        });
        Schema::create('tool_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tool_record_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('mime', 60);
            $t->unsignedInteger('size');
            $t->timestamps();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE tool_records ADD CHECK (
 (module='people' AND family_group_id IS NOT NULL AND owner_user_id IS NULL AND household_id IS NULL)
 OR (module IN ('assets','vehicles') AND household_id IS NOT NULL AND owner_user_id IS NULL AND family_group_id IS NULL)
 OR (module='bills' AND family_group_id IS NULL AND ((owner_user_id IS NULL) <> (household_id IS NULL))))");
        }
    }

    public function down(): void
    {
        foreach (['tool_attachments', 'tool_logs', 'family_relationships', 'tool_records'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
