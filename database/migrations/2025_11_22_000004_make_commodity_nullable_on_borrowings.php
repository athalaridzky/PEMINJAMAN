<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Attempt to drop foreign key if exists, then modify column to nullable
        Schema::table('borrowings', function (Blueprint $table) {
            // drop foreign key if present (name follows Laravel convention)
            try {
                $table->dropForeign(['commodity_id']);
            } catch (\Throwable $e) {
                // ignore if FK does not exist
            }
        });

        // Change column to nullable using raw SQL to avoid requiring doctrine/dbal
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE `borrowings` MODIFY `commodity_id` BIGINT UNSIGNED NULL');
            // re-create foreign key (nullable) if commodities table exists
            Schema::table('borrowings', function (Blueprint $table) {
                $table->foreign('commodity_id')->references('id')->on('commodities')->nullOnDelete();
            });
        } else {
            // fallback to Schema change if possible
            Schema::table('borrowings', function (Blueprint $table) {
                $table->unsignedBigInteger('commodity_id')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('borrowings', function (Blueprint $table) {
            try {
                $table->dropForeign(['commodity_id']);
            } catch (\Throwable $e) {
            }
        });

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE `borrowings` MODIFY `commodity_id` BIGINT UNSIGNED NOT NULL');
            Schema::table('borrowings', function (Blueprint $table) {
                $table->foreign('commodity_id')->references('id')->on('commodities')->cascadeOnDelete();
            });
        } else {
            Schema::table('borrowings', function (Blueprint $table) {
                $table->unsignedBigInteger('commodity_id')->nullable(false)->change();
            });
        }
    }
};
