<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The last standing each student was alerted about, per class-subject,
        // so an alert fires once when the level drops, not on every record.
        Schema::create('attendance_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_subject_id')->constrained('class_subject')->cascadeOnDelete();
            $table->string('level', 20)->default('good'); // good, warning, at_risk
            $table->unsignedTinyInteger('rate')->default(100);
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'class_subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_alerts');
    }
};
