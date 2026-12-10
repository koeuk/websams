<?php

namespace Tests\Feature;

use App\Models\StaffRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class StaffRoleTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    private function makeRole(array $permissions = ['attendance.view']): StaffRole
    {
        return StaffRole::create(['name' => 'Attendance reader', 'permissions' => $permissions]);
    }

    public function test_full_access_admin_can_manage_staff_roles(): void
    {
        $this->actingAs($this->makeUser('admin'));
        $this->post('/admin/staff-roles', [
            'name' => 'Registrar', 'description' => 'Academic office', 'permissions' => ['academic.manage', 'users.manage'],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $role = StaffRole::where('name', 'Registrar')->firstOrFail();
        $this->assertSame(['academic.manage', 'users.manage'], $role->permissions);
        $this->get('/admin/staff-roles')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('StaffRoles/Index', false)->has('roles', 1)->where('roles.0.users_count', 0)
            ->has('permissions', count(StaffRole::PERMISSIONS)));

        $this->put("/admin/staff-roles/{$role->id}", [
            'name' => 'Registrar', 'permissions' => ['attendance.manage'],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(['attendance.manage'], $role->fresh()->permissions);

        $this->delete("/admin/staff-roles/{$role->id}")->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('staff_roles', ['id' => $role->id]);
    }

    public function test_role_validation_rejects_duplicate_names_and_invalid_permissions(): void
    {
        $role = $this->makeRole();
        $this->actingAs($this->makeUser('admin'));

        $this->post('/admin/staff-roles', ['name' => $role->name, 'permissions' => ['attendance.view']])
            ->assertSessionHasErrors('name');
        foreach ([[], ['unknown'], ['attendance.view', 'attendance.view']] as $permissions) {
            $this->post('/admin/staff-roles', ['name' => 'Invalid role', 'permissions' => $permissions])
                ->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('staff_roles', 1);
    }

    public function test_assigned_roles_cannot_be_deleted_even_for_soft_deleted_users(): void
    {
        $role = $this->makeRole();
        $staff = $this->makeUser('admin', ['staff_role_id' => $role->id]);
        $this->actingAs($this->makeUser('admin'));

        $this->delete("/admin/staff-roles/{$role->id}")->assertSessionHas('error');
        $staff->delete();
        $this->delete("/admin/staff-roles/{$role->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('staff_roles', ['id' => $role->id]);
    }

    public function test_limited_admin_cannot_manage_roles_even_with_settings_permission(): void
    {
        $role = $this->makeRole(['settings.manage']);
        $this->actingAs($this->makeUser('admin', ['staff_role_id' => $role->id]));
        $payload = ['name' => 'Escalated', 'permissions' => array_keys(StaffRole::PERMISSIONS)];

        $this->get('/admin/staff-roles')->assertForbidden();
        $this->post('/admin/staff-roles', $payload)->assertForbidden();
        $this->put("/admin/staff-roles/{$role->id}", $payload)->assertForbidden();
        $this->delete("/admin/staff-roles/{$role->id}")->assertForbidden();
        $this->assertSame(['settings.manage'], $role->fresh()->permissions);
        $this->assertDatabaseCount('staff_roles', 1);
    }

    public function test_read_only_admin_can_view_but_cannot_change_attendance_or_settings(): void
    {
        $role = $this->makeRole();
        $admin = $this->makeUser('admin', ['staff_role_id' => $role->id]);
        $this->actingAs($admin);

        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/settings')->assertOk();
        $this->get('/admin/attendance')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', ['attendance.view'])->where('auth.staffRole', $role->name));
        $this->get('/admin/users')->assertRedirect('/admin/dashboard');
        $this->get('/admin/attendance/create')->assertRedirect('/admin/dashboard');
        $this->from('/admin/attendance')->post('/admin/attendance', [])->assertRedirect('/admin/attendance')->assertSessionHas('error');
        $this->put('/admin/settings', ['university_phone' => '123'])->assertSessionHas('error');
        $this->put('/admin/profile', ['name' => 'Updated name', 'email' => $admin->email])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Updated name', $admin->fresh()->name);
    }

    public function test_attendance_management_includes_read_access(): void
    {
        $role = $this->makeRole(['attendance.manage']);
        $admin = $this->makeUser('admin', ['staff_role_id' => $role->id]);
        $this->assertTrue($admin->hasPermission('attendance.view'));
        $this->actingAs($admin)->get('/admin/attendance')->assertOk();
        $this->get('/admin/attendance/create')->assertOk();
    }

    public function test_full_access_admin_can_assign_and_remove_a_staff_role(): void
    {
        $role = $this->makeRole();
        $staff = $this->makeUser('admin');
        $payload = ['name' => $staff->name, 'email' => $staff->email, 'role' => 'admin', 'staff_role_id' => $role->id];
        $this->actingAs($this->makeUser('admin'))->put("/admin/users/{$staff->id}", $payload)
            ->assertSessionHasNoErrors();
        $this->assertSame($role->id, $staff->fresh()->staff_role_id);

        $payload['staff_role_id'] = null;
        $this->put("/admin/users/{$staff->id}", $payload)->assertSessionHasNoErrors();
        $this->assertNull($staff->fresh()->staff_role_id);
    }

    public function test_limited_user_manager_cannot_create_edit_or_delete_admins(): void
    {
        $role = $this->makeRole(['users.manage']);
        $limited = $this->makeUser('admin', ['staff_role_id' => $role->id]);
        $admin = $this->makeUser('admin');
        $this->actingAs($limited);

        $this->post('/admin/users', [
            'name' => 'New admin', 'email' => 'new-admin@example.com', 'role' => 'admin', 'password' => 'password123',
        ])->assertForbidden();
        foreach ([$limited, $admin] as $target) {
            $this->put("/admin/users/{$target->id}", [
                'name' => 'Changed', 'email' => $target->email, 'role' => 'admin', 'staff_role_id' => null,
            ])->assertForbidden();
            $this->delete("/admin/users/{$target->id}")->assertSessionHas('error');
            $this->assertFalse($target->fresh()->trashed());
        }

        $student = $this->makeUser('student');
        $this->put("/admin/users/{$student->id}", ['name' => 'Updated student', 'email' => $student->email, 'role' => 'student'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Updated student', $student->fresh()->name);
    }

    public function test_non_admins_cannot_manage_staff_roles(): void
    {
        foreach (['teacher', 'student'] as $type) {
            $this->actingAs($this->makeUser($type))->get('/admin/staff-roles')->assertForbidden();
            $this->post('/admin/staff-roles', ['name' => 'Forbidden', 'permissions' => ['users.manage']])->assertForbidden();
        }
    }

    public function test_limited_admin_cannot_bypass_account_restrictions_through_csv_import(): void
    {
        $role = $this->makeRole(['users.manage']);
        $admin = $this->makeUser('admin');
        $deletedAdmin = $this->makeUser('admin');
        $deletedAdmin->delete();
        $file = UploadedFile::fake()->createWithContent('import.csv', implode("\n", [
            'role,name,email,password',
            'admin,New Admin,new-admin@example.com,password123',
            "student,Changed Admin,{$admin->email},password123",
            "teacher,Restored Admin,{$deletedAdmin->email},password123",
            'student,Allowed Student,allowed-student@example.com,password123',
        ]));

        $this->actingAs($this->makeUser('admin', ['staff_role_id' => $role->id]))
            ->post('/admin/import', ['type' => 'users', 'file' => $file])
            ->assertSessionHas('importResult', fn ($result) => $result['skipped'] === 3 && $result['created'] === 1);

        $this->assertDatabaseMissing('users', ['email' => 'new-admin@example.com']);
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue($deletedAdmin->fresh()->trashed());
    }

    public function test_user_import_permission_does_not_allow_enrollment_imports(): void
    {
        $role = $this->makeRole(['users.manage']);
        $this->actingAs($this->makeUser('admin', ['staff_role_id' => $role->id]));
        $this->get('/admin/import')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('canImportEnrollments', false));
        $this->post('/admin/import', [
            'type' => 'enrollments',
            'file' => UploadedFile::fake()->createWithContent('enrollments.csv', "student,class,status\n"),
        ])->assertForbidden();

        $role->update(['permissions' => ['users.manage', 'academic.manage']]);
        $this->actingAs($this->makeUser('admin', ['staff_role_id' => $role->id]));
        $this->post('/admin/import', [
            'type' => 'enrollments',
            'file' => UploadedFile::fake()->createWithContent('enrollments.csv', "student,class,status\n"),
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('importResult');
    }
}
