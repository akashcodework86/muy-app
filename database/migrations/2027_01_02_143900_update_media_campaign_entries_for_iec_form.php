<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('media_campaign_entries')) {
            return;
        }

        Schema::table('media_campaign_entries', function (Blueprint $table): void {
            if (! Schema::hasColumn('media_campaign_entries', 'venue')) {
                $table->string('venue', 255)->nullable()->after('campaign_title');
            }
        });

        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            Schema::table('media_campaign_entries', function (Blueprint $table): void {
                $table->string('channel_name', 255)->nullable()->change();
                $table->string('coverage_area', 191)->nullable()->change();
            });

            return;
        }

        DB::statement('ALTER TABLE `media_campaign_entries` MODIFY `channel_name` VARCHAR(255) NULL');
        DB::statement('ALTER TABLE `media_campaign_entries` MODIFY `coverage_area` VARCHAR(191) NULL');
    }

    public function down(): void
    {
        if (! Schema::hasTable('media_campaign_entries')) {
            return;
        }

        if (Schema::hasColumn('media_campaign_entries', 'venue')) {
            Schema::table('media_campaign_entries', function (Blueprint $table): void {
                $table->dropColumn('venue');
            });
        }

        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("UPDATE `media_campaign_entries` SET `channel_name` = '' WHERE `channel_name` IS NULL");
        DB::statement("UPDATE `media_campaign_entries` SET `coverage_area` = '' WHERE `coverage_area` IS NULL");
        DB::statement('ALTER TABLE `media_campaign_entries` MODIFY `channel_name` VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE `media_campaign_entries` MODIFY `coverage_area` VARCHAR(191) NOT NULL');
    }
};
