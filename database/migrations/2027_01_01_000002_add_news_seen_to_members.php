<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The newest activity this person has seen. Empty until the first visit, so nobody finds old news marked as new.
        Schema::table('members', fn (Blueprint $table) => $table->unsignedBigInteger('news_seen_id')->nullable());
    }

    public function down(): void
    {
        Schema::table('members', fn (Blueprint $table) => $table->dropColumn('news_seen_id'));
    }
};
