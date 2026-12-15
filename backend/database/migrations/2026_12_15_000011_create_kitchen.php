<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->string('name', 100);
            $t->string('method', 2000)->nullable();
            $t->json('ingredients');
            $t->unsignedSmallInteger('minutes');
            $t->unsignedTinyInteger('servings');
            $t->unsignedInteger('version')->default(1);
            $t->string('preset', 40)->nullable();
            $t->timestamps();
            $t->unique(['household_id', 'id']);
            $t->unique(['household_id', 'preset']);
            $t->index(['household_id', 'name']);
        });
        Schema::create('meal_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_id')->constrained();
            $t->foreignId('recipe_id');
            $t->foreign(['household_id', 'recipe_id'])->references(['household_id', 'id'])->on('recipes');
            $t->foreignId('created_by')->constrained('users');
            $t->date('day');
            $t->enum('slot', ['breakfast', 'lunch', 'dinner']);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['household_id', 'day', 'slot']);
        });
        Schema::create('shopping_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_id')->constrained();
            $t->date('week');
            $t->string('name', 80);
            $t->string('unit', 20);
            $t->unsignedInteger('quantity');
            $t->boolean('checked')->default(false);
            $t->boolean('manual')->default(false);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['household_id', 'week', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['shopping_items', 'meal_plans', 'recipes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
