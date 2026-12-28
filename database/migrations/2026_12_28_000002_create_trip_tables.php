<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('location', 120)->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            // Encrypted so the organizer can share the link again, hashed for the lookup
            $table->text('invite_token');
            $table->string('invite_token_hash', 64)->unique();
            $table->boolean('invite_enabled')->default(true);
            $table->timestampsTz();
        });

        // Couples and families; people travelling alone have none
        Schema::create('parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->timestampsTz();
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('name', 60);
            $table->boolean('is_organizer')->default(false);
            $table->boolean('is_child')->default(false);
            $table->boolean('shares_costs')->default(true);
            $table->text('diet')->nullable();
            $table->text('diet_note')->nullable();
            $table->timestampTz('joined_at')->nullable();
            $table->timestampTz('removed_at')->nullable();
            $table->timestampsTz();
            $table->unique(['trip_id', 'user_id']);
        });

        Schema::create('meals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('slot', 20);
            $table->string('dish', 120)->nullable();
            $table->timestampsTz();
            $table->unique(['trip_id', 'date', 'slot']);
        });

        Schema::create('meal_member', function (Blueprint $table) {
            $table->foreignId('meal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->index()->constrained()->cascadeOnDelete();
            $table->primary(['meal_id', 'member_id']);
        });

        Schema::create('shopping_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('meal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('name', 80);
            $table->string('quantity', 40)->nullable();
            $table->timestampTz('done_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('paid_by_member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('created_by_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('title', 80);
            $table->unsignedInteger('amount_cents');
            $table->date('spent_on');
            $table->timestampsTz();
        });

        // Payments between members that settle a debt
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('from_member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('to_member_id')->constrained('members')->cascadeOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->timestampsTz();
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 40);
            $table->string('subject', 200)->nullable();
            $table->timestampTz('created_at');
            $table->index(['trip_id', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['activities', 'settlements', 'expenses', 'shopping_items', 'meal_member', 'meals', 'members', 'parties', 'trips'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
