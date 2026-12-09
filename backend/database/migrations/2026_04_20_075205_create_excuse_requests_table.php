<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('excuse_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->cascadeOnDelete(); // null = requested in advance
            $table->foreignId('class_subject_id')->nullable()->constrained('class_subject')->cascadeOnDelete();
            $table->string('type', 20)->default('other');   // sick, family, official, other
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->string('attachment_path')->nullable();
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reviewer_note')->nullable();
            $table->timestamps();
            $table->unique('attendance_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('excuse_requests');
    }
};
