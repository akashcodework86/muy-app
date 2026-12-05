<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('fiscal_years')
            ->where('code', '2026-27')
            ->where('starts_on', '2026-04-02')
            ->where('ends_on', '2027-04-01')
            ->update([
                'starts_on' => '2026-04-01',
                'ends_on' => '2027-03-31',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('fiscal_years')
            ->where('code', '2026-27')
            ->where('starts_on', '2026-04-01')
            ->where('ends_on', '2027-03-31')
            ->update([
                'starts_on' => '2026-04-02',
                'ends_on' => '2027-04-01',
                'updated_at' => now(),
            ]);
    }
};
