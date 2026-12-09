<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_subject_id')->constrained('class_subject')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->date('date');
            $table->foreignId('time_slot_id')->nullable()->constrained('time_slots')->nullOnDelete();
            $table->string('status', 20)->index();
            $table->foreign('status')->references('code')->on('attendance_statuses')->cascadeOnUpdate()->restrictOnDelete();
            $table->text('remarks')->nullable();

            // How and when the record was captured
            $table->string('method', 20)->default('manual');  // manual, qr, token, bulk, admin
            $table->timestamp('check_in_at')->nullable();
            $table->unsignedSmallInteger('minutes_late')->nullable();
            $table->unsignedBigInteger('qr_session_id')->nullable()->index(); // qr_sessions is created later

            // Evidence for self check-in
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('device_id', 100)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->unique(['class_subject_id', 'student_id', 'date', 'time_slot_id'], 'attendance_unique');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
