<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('demo_days') || ! Schema::hasColumn('demo_days', 'incubatee_name')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE demo_days MODIFY incubatee_name TEXT NOT NULL');

            return;
        }

        Schema::table('demo_days', function (Blueprint $table): void {
            $table->text('incubatee_name')->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('demo_days') || ! Schema::hasColumn('demo_days', 'incubatee_name')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE demo_days MODIFY incubatee_name VARCHAR(255) NOT NULL');

            return;
        }

        Schema::table('demo_days', function (Blueprint $table): void {
            $table->string('incubatee_name', 255)->change();
        });
    }
};
