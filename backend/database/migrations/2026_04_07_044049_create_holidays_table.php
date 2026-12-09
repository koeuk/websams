<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->json('name');                          // translatable
            $table->date('start_date')->index();
            $table->date('end_date')->index();             // same as start for a one-day holiday
            $table->string('type', 20)->default('public'); // public, school, exam, other
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
