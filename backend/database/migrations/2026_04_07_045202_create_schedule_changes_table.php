<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One-off changes to the weekly timetable: a cancelled session or an extra make-up class
        Schema::create('schedule_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_subject_id')->constrained('class_subject')->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('time_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);                 // cancelled, makeup
            $table->string('room', 50)->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['class_subject_id', 'date', 'time_slot_id', 'type'], 'schedule_change_unique');
            $table->index(['date', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_changes');
    }
};
