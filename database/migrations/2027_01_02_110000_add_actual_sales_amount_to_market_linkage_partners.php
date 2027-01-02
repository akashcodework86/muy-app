<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('market_linkage_partners', function (Blueprint $table): void {
            $table->decimal('actual_sales_amount', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('market_linkage_partners', function (Blueprint $table): void {
            $table->dropColumn('actual_sales_amount');
        });
    }
};
