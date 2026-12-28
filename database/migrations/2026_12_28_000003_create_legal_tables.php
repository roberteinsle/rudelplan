<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->jsonb('value');
            $table->timestampsTz();
        });

        // The published text, so that it only changes when the operator generates it again
        Schema::create('legal_pages', function (Blueprint $table) {
            $table->string('kind', 20)->primary();
            $table->text('body');
            $table->string('fingerprint', 64);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_pages');
        Schema::dropIfExists('settings');
    }
};
