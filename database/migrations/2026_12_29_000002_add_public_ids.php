<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Everything that appears in an address */
    private const TABLES = ['trips', 'members', 'shopping_items', 'expenses', 'settlements'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->string('public_id', 12)->nullable()->unique());

            foreach (DB::table($name)->pluck('id') as $id) {
                DB::table($name)->where('id', $id)->update(['public_id' => Str::lower(Str::random(12))]);
            }

            Schema::table($name, fn (Blueprint $table) => $table->string('public_id', 12)->nullable(false)->change());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('public_id'));
        }
    }
};
