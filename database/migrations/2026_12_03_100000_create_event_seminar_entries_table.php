<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_seminar_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('event_name', 255);
            $table->date('event_date');
            $table->string('venue', 255);
            $table->text('brief');
            $table->json('photos_json');
            $table->unsignedBigInteger('submitted_by_user_id');
            $table->string('submitted_by_name', 191);
            $table->timestamps();

            $table->index('event_date', 'ese_event_date_idx');
            $table->index('submitted_by_user_id', 'ese_submitter_idx');
            $table->foreign('submitted_by_user_id', 'fk_event_seminar_submitter')
                ->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_seminar_entries');
    }
};
