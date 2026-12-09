<?php

namespace Tests\Feature;

use App\Models\Gender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class GenderTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    public function test_built_in_genders_exist(): void
    {
        $this->assertSame(['male', 'female', 'other'], Gender::activeCodes());
    }

    public function test_admin_can_create_a_gender_and_assign_it_to_a_user(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->post('/admin/genders', [
            'code' => 'prefer_not_to_say', 'name' => ['en' => 'Prefer not to say', 'km' => 'មិនចង់បញ្ជាក់'], 'is_active' => true, 'sort_order' => 4,
        ])->assertRedirect();

        $this->assertContains('prefer_not_to_say', Gender::activeCodes());

        $user = $this->makeUser('student', ['gender' => 'prefer_not_to_say']);
        $this->assertSame('Prefer not to say', $user->fresh()->gender_label);
    }

    public function test_user_form_rejects_unknown_or_inactive_gender(): void
    {
        Gender::create(['code' => 'old', 'name' => ['en' => 'Old'], 'is_active' => false]);
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');

        foreach (['unknown', 'old'] as $code) {
            $this->actingAs($admin)
                ->put("/admin/users/{$student->id}", ['name' => $student->name, 'email' => $student->email, 'role' => 'student', 'gender' => $code])
                ->assertSessionHasErrors('gender');
        }
    }

    public function test_cannot_delete_built_in_or_used_gender(): void
    {
        $admin = $this->makeUser('admin');
        $custom = Gender::create(['code' => 'custom', 'name' => ['en' => 'Custom']]);
        $this->makeUser('student', ['gender' => 'custom']);

        $this->actingAs($admin)->delete('/admin/genders/'.Gender::where('code', 'male')->value('id'));
        $this->actingAs($admin)->delete("/admin/genders/{$custom->id}");

        $this->assertDatabaseHas('genders', ['code' => 'male']);
        $this->assertDatabaseHas('genders', ['code' => 'custom']);
    }

    public function test_unused_custom_gender_can_be_deleted(): void
    {
        $custom = Gender::create(['code' => 'custom', 'name' => ['en' => 'Custom']]);

        $this->actingAs($this->makeUser('admin'))->delete("/admin/genders/{$custom->id}");

        $this->assertDatabaseMissing('genders', ['code' => 'custom']);
    }

    public function test_api_returns_active_gender_options_and_profile_label(): void
    {
        $student = $this->makeUser('student', ['gender' => 'female']);
        Sanctum::actingAs($student);

        $this->getJson('/api/genders')->assertOk()->assertJsonFragment(['value' => 'female', 'label' => 'Female']);
        $this->getJson('/api/student/profile')->assertJsonPath('gender_label', 'Female');
    }
}
