<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();             // stored in attendances.status
            $table->json('name');                              // translatable label
            $table->string('color', 20)->default('slate');     // tailwind colour family for badges
            $table->decimal('weight', 3, 2)->default(0);       // 1 = counts as present, 0.5 = half, 0 = absent
            $table->boolean('counts_in_total')->default(true); // false = left out of the rate (e.g. excused)
            $table->boolean('is_system')->default(false);      // core statuses the app relies on; cannot be deleted
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Core statuses (system data, needed by every install and by tests)
        $now = now();
        DB::table('attendance_statuses')->insert([
            ['code' => 'present', 'name' => json_encode(['en' => 'Present', 'km' => 'វត្តមាន', 'zh' => '出席']), 'color' => 'emerald', 'weight' => 1,   'counts_in_total' => true,  'is_system' => true, 'is_active' => true, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'late',    'name' => json_encode(['en' => 'Late',    'km' => 'យឺត',     'zh' => '迟到']), 'color' => 'amber',   'weight' => 1,   'counts_in_total' => true,  'is_system' => true, 'is_active' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'absent',  'name' => json_encode(['en' => 'Absent',  'km' => 'អវត្តមាន', 'zh' => '缺席']), 'color' => 'rose',    'weight' => 0,   'counts_in_total' => true,  'is_system' => true, 'is_active' => true, 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'excused', 'name' => json_encode(['en' => 'Excused', 'km' => 'មានច្បាប់', 'zh' => '请假']), 'color' => 'sky',     'weight' => 0,   'counts_in_total' => false, 'is_system' => true, 'is_active' => true, 'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_statuses');
    }
};
