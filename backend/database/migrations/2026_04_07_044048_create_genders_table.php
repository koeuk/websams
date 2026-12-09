<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('genders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();         // stored in users.gender
            $table->json('name');                          // translatable label
            $table->boolean('is_system')->default(false);  // built-in options; cannot be deleted
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Built-in options (system data, needed by every install and by tests)
        $now = now();
        DB::table('genders')->insert([
            ['code' => 'male',   'name' => json_encode(['en' => 'Male',   'km' => 'ប្រុស', 'zh' => '男']),   'is_system' => true, 'is_active' => true, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'female', 'name' => json_encode(['en' => 'Female', 'km' => 'ស្រី',  'zh' => '女']),   'is_system' => true, 'is_active' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'other',  'name' => json_encode(['en' => 'Other',  'km' => 'ផ្សេងៗ', 'zh' => '其他']), 'is_system' => true, 'is_active' => true, 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('genders');
    }
};
