<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\YearLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class YearLevelTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    public function test_default_levels_exist(): void
    {
        $this->assertSame([1, 2, 3, 4], YearLevel::activeLevels());
    }

    public function test_admin_can_add_a_level_and_assign_it(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->post('/admin/year-levels', [
            'level' => 5, 'name' => ['en' => 'Year 5', 'km' => 'ឆ្នាំទី៥'], 'is_active' => true, 'sort_order' => 5,
        ])->assertRedirect();

        $student = $this->makeUser('student');
        $this->actingAs($admin)
            ->put("/admin/users/{$student->id}", ['name' => $student->name, 'email' => $student->email, 'role' => 'student', 'year_level' => 5])
            ->assertSessionHasNoErrors();

        $this->assertSame('Year 5', $student->fresh()->year_level_label);
    }

    public function test_unknown_or_inactive_level_is_rejected(): void
    {
        YearLevel::cached(); // warm the cache so the test proves saving a level clears it
        YearLevel::where('level', 4)->first()->update(['is_active' => false]);
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');

        foreach ([9, 4] as $level) {
            $this->actingAs($admin)
                ->put("/admin/users/{$student->id}", ['name' => $student->name, 'email' => $student->email, 'role' => 'student', 'year_level' => $level])
                ->assertSessionHasErrors('year_level');
        }
    }

    public function test_level_in_use_cannot_be_deleted_or_renumbered(): void
    {
        $admin = $this->makeUser('admin');
        $level = YearLevel::where('level', 2)->first();
        SchoolClass::create(['name' => 'Year 2-A', 'academic_year' => '2025-2026', 'year_level' => 2]);

        $this->actingAs($admin)->delete("/admin/year-levels/{$level->id}");
        $this->assertDatabaseHas('year_levels', ['level' => 2]);

        $this->actingAs($admin)->put("/admin/year-levels/{$level->id}", ['level' => 7, 'name' => ['en' => 'Year 2']])
            ->assertSessionHasErrors('level');
    }

    public function test_unused_level_can_be_deleted(): void
    {
        $level = YearLevel::create(['level' => 6, 'name' => ['en' => 'Year 6']]);

        $this->actingAs($this->makeUser('admin'))->delete("/admin/year-levels/{$level->id}");

        $this->assertDatabaseMissing('year_levels', ['level' => 6]);
    }

    public function test_profile_api_returns_translated_label(): void
    {
        $student = $this->makeUser('student', ['year_level' => 3]);
        Sanctum::actingAs($student);

        $this->getJson('/api/student/profile')->assertJsonPath('year_level_label', 'Year 3');
        $this->getJson('/api/year-levels')->assertJsonFragment(['value' => 3, 'label' => 'Year 3']);
    }
}
