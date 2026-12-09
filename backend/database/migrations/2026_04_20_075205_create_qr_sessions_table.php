<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_subject_id')->constrained('class_subject')->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('time_slot_id')->nullable()->constrained('time_slots')->nullOnDelete();
            $table->string('token', 64)->unique();
            $table->date('date');
            $table->timestamp('expires_at');
            $table->boolean('is_active')->default(true);
            $table->timestamp('closed_at')->nullable();

            // Rotating code: 0 = static token; otherwise a new code every N seconds
            $table->unsignedSmallInteger('rotate_seconds')->default(0);
            $table->string('secret', 64)->nullable();

            // Location check: students must be within radius_m of this point
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('radius_m')->nullable();

            // Overrides the global late threshold for this session
            $table->unsignedSmallInteger('late_after_minutes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_sessions');
    }
};
