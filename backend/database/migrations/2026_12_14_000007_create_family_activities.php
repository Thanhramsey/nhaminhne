<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_delegates', function (Blueprint $t) {
            $t->foreignId('family_group_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('household_id')->constrained();
            $t->primary(['family_group_id', 'user_id']);
            $t->unique(['family_group_id', 'household_id']);
        });
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('family_group_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->string('title', 100);
            $t->unsignedBigInteger('chosen_option_id')->nullable();
            $t->timestamps();
            $t->unique(['family_group_id', 'id']);
        });
        Schema::create('plan_options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->date('day');
            $t->char('hour', 5);
            $t->string('place', 120);
            $t->unique(['plan_id', 'id']);
            $t->unique(['plan_id', 'day', 'hour', 'place']);
            $t->timestamps();
        });
        Schema::create('plan_votes', function (Blueprint $t) {
            $t->foreignId('plan_id')->constrained();
            $t->foreignId('option_id');
            $t->foreign(['plan_id', 'option_id'])->references(['plan_id', 'id'])->on('plan_options');
            $t->foreignId('user_id')->constrained();
            $t->primary(['plan_id', 'user_id']);
        });
        Schema::create('plan_participants', function (Blueprint $t) {
            $t->foreignId('plan_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->enum('status', ['yes', 'no', 'maybe']);
            $t->primary(['plan_id', 'user_id']);
        });
        Schema::create('checklist_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained();
            $t->string('title', 120);
            $t->foreignId('created_by')->constrained('users');
            $t->boolean('done')->default(false);
            $t->timestamps();
        });
        Schema::create('expense_groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('family_group_id')->constrained();
            $t->foreignId('plan_id')->nullable();
            $t->foreign(['family_group_id', 'plan_id'])->references(['family_group_id', 'id'])->on('plans');
            $t->foreignId('created_by')->constrained('users');
            $t->string('title', 100);
            $t->timestamps();
        });
        Schema::create('expense_group_members', function (Blueprint $t) {
            $t->foreignId('expense_group_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('household_id')->nullable()->constrained();
            $t->string('label', 120);
            $t->primary(['expense_group_id', 'user_id']);
            $t->unique(['expense_group_id', 'household_id']);
        });
        Schema::create('shared_expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('expense_group_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('payer_id');
            $t->foreign(['expense_group_id', 'payer_id'])->references(['expense_group_id', 'user_id'])->on('expense_group_members');
            $t->string('title', 120);
            $t->unsignedBigInteger('amount');
            $t->enum('method', ['equal', 'percent', 'fixed', 'weight']);
            $t->uuid('request_id');
            $t->unique(['expense_group_id', 'request_id']);
            $t->unique(['expense_group_id', 'id']);
            $t->timestamp('voided_at')->nullable();
            $t->timestamps();
        });
        Schema::create('expense_allocations', function (Blueprint $t) {
            $t->foreignId('expense_group_id');
            $t->foreignId('shared_expense_id');
            $t->foreignId('user_id');
            $t->foreign(['expense_group_id', 'shared_expense_id'], 'allocation_expense')->references(['expense_group_id', 'id'])->on('shared_expenses');
            $t->foreign(['expense_group_id', 'user_id'], 'allocation_member')->references(['expense_group_id', 'user_id'])->on('expense_group_members');
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('units');
            $t->primary(['shared_expense_id', 'user_id']);
        });
        Schema::create('settlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('expense_group_id')->constrained();
            foreach (['sender_id', 'recipient_id'] as $column) {
                $t->foreignId($column);
                $t->foreign(['expense_group_id', $column])->references(['expense_group_id', 'user_id'])->on('expense_group_members');
            }
            $t->unsignedBigInteger('amount');
            $t->enum('status', ['pending', 'received', 'rejected', 'cancelled'])->default('pending');
            $t->uuid('request_id');
            $t->unique(['expense_group_id', 'request_id']);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settlements', 'expense_allocations', 'shared_expenses', 'expense_group_members', 'expense_groups', 'checklist_items', 'plan_participants', 'plan_votes', 'plan_options', 'plans', 'family_delegates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
