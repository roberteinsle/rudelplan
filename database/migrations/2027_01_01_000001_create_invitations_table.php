<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Requests for an account and the invitations that come from them. Trips have their own invite links.
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 60);
            $table->string('last_name', 60)->nullable();
            $table->string('email')->index();
            $table->text('phone')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('token_hash', 64)->nullable()->unique();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('can_create_trips')->default(false);
        });

        // Whoever is already here keeps everything they could do before
        DB::table('users')->update(['can_create_trips' => true]);
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('can_create_trips'));
    }
};
