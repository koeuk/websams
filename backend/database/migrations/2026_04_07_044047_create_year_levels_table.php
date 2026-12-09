<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('year_levels', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('level')->unique();   // stored in users.year_level and school_classes.year_level
            $table->json('name');                             // translatable label, e.g. "Year 1"
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Default levels for a four-year bachelor programme
        $now = now();
        $names = [
            1 => ['en' => 'Year 1', 'km' => 'ឆ្នាំទី១', 'zh' => '一年级'],
            2 => ['en' => 'Year 2', 'km' => 'ឆ្នាំទី២', 'zh' => '二年级'],
            3 => ['en' => 'Year 3', 'km' => 'ឆ្នាំទី៣', 'zh' => '三年级'],
            4 => ['en' => 'Year 4', 'km' => 'ឆ្នាំទី៤', 'zh' => '四年级'],
        ];
        DB::table('year_levels')->insert(array_map(fn ($level) => [
            'level' => $level, 'name' => json_encode($names[$level]), 'is_active' => true,
            'sort_order' => $level, 'created_at' => $now, 'updated_at' => $now,
        ], array_keys($names)));
    }

    public function down(): void
    {
        Schema::dropIfExists('year_levels');
    }
};
