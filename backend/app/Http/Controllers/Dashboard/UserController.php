<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\Gender;
use App\Enums\UserStatus;
use App\Models\YearLevel;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = QueryBuilder::for(User::class)
            ->allowedFilters(
                AllowedFilter::exact('role'),
                AllowedFilter::callback('search', fn ($q, $v) => $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$v}%")
                    ->orWhere('email', 'like', "%{$v}%")
                    ->orWhere('id_number', 'like', "%{$v}%")
                )),
                AllowedFilter::exact('year_level'),
                AllowedFilter::exact('status'),
            )
            ->latest()
            ->paginate($this->limit())
            ->withQueryString();

        return Inertia::render('Users/Index', [
            'users'       => $users,
            'filters'     => $request->input('filter', []),
            'roles'       => ['admin', 'teacher', 'student'],
            ...$this->formOptions(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Users/Create', [
            'roles'      => ['admin', 'teacher', 'student'],
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        $this->guardAdminChanges($request, $validated);

        $validated['password'] = Hash::make($validated['password']);

        if ($request->hasFile('profile_photo')) {
            $validated['profile_photo'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        DB::beginTransaction();
        try {
            User::create($validated);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function show(User $user)
    {
        return Inertia::render('Users/Show', ['user' => $user->load('course:id,name,code', 'staffRole:id,name'), 'roles' => ['admin', 'teacher', 'student'], ...$this->formOptions()]);
    }

    public function edit(User $user)
    {
        return Inertia::render('Users/Edit', [
            'user'       => $user,
            'roles'      => ['admin', 'teacher', 'student'],
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate($this->rules($user));
        $this->guardAdminChanges($request, $validated, $user);

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo) {
                Storage::disk('public')->delete($user->profile_photo);
            }
            $validated['profile_photo'] = $request->file('profile_photo')->store('profile-photos', 'public');
        } else {
            unset($validated['profile_photo']);
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        DB::beginTransaction();
        try {
            $user->update($validated);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function delete(User $user)
    {
        return Inertia::render('Users/Delete', ['user' => $user]);
    }

    public function destroy(User $user)
    {
        if ($user->role === 'admin' && auth()->user()->staff_role_id) {
            return back()->with('error', 'Only a full-access admin can delete admin accounts.');
        }
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete yourself.');
        }

        DB::beginTransaction();
        try {
            $user->tokens()->delete(); // sign the user out of the portals
            $user->delete();           // soft delete: attendance history is kept
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }

    /** Choices the user form needs. */
    private function formOptions(): array
    {
        return [
            'genders'         => Gender::options(),
            'statuses'        => UserStatus::cases(),
            'yearLevels'      => YearLevel::options(),
            'courses'         => Course::orderBy('code')->get(['id', 'name', 'code']),
            'employmentTypes' => User::EMPLOYMENT_TYPES,
            'titles'          => User::TITLES,
            'relationships'   => User::GUARDIAN_RELATIONSHIPS,
            'locales'         => User::LOCALES,
            'staffRoles'      => \App\Models\StaffRole::orderBy('name')->get(['id', 'name']),
            'canAssignRoles'  => ! request()->user()?->staff_role_id,
        ];
    }

    private function rules(?User $user = null): array
    {
        return [
            'name'                    => 'required|string|max:255',
            'name_km'                 => 'nullable|string|max:255',
            'title'                   => ['nullable', Rule::in(User::TITLES)],
            'email'                   => ['required', 'email', Rule::unique('users', 'email')->ignore($user?->id)],
            'password'                => [$user ? 'nullable' : 'required', 'string', 'min:6'],
            'role'                    => 'required|in:admin,teacher,student',
            'staff_role_id'           => 'nullable|exists:staff_roles,id',
            'phone'                   => 'nullable|string|max:20',
            'year_level'              => ['nullable', 'integer', Rule::in(YearLevel::activeLevels())],
            'id_number'               => ['nullable', 'string', 'max:50', Rule::unique('users', 'id_number')->ignore($user?->id)],
            'national_id'             => ['nullable', 'string', 'max:30', Rule::unique('users', 'national_id')->ignore($user?->id)],
            'gender'                  => ['nullable', Rule::in(Gender::activeCodes())],
            'date_of_birth'           => 'nullable|date|before:today',
            'address'                 => 'nullable|string',
            'status'                  => ['nullable', Rule::enum(UserStatus::class)],
            'locale'                  => ['nullable', Rule::in(User::LOCALES)],
            'telegram_chat_id'        => 'nullable|string|max:50',
            'course_id'               => 'nullable|exists:courses,id',
            'batch'                   => 'nullable|string|max:20',
            'guardian_name'           => 'nullable|string|max:255',
            'guardian_relationship'   => ['nullable', Rule::in(User::GUARDIAN_RELATIONSHIPS)],
            'guardian_phone'          => 'nullable|string|max:20',
            'guardian_email'          => 'nullable|email|max:255',
            'emergency_contact_name'  => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'enrollment_date'         => 'nullable|date',
            'department'              => 'nullable|string|max:255',
            'qualification'           => 'nullable|string|max:255',
            'employment_type'         => ['nullable', Rule::in(User::EMPLOYMENT_TYPES)],
            'hire_date'               => 'nullable|date',
            'profile_photo'           => 'nullable|image|max:2048',
        ];
    }

    /**
     * Only full-access admins may create admins or change anyone's staff role,
     * so a limited admin cannot give themselves (or others) more access.
     */
    private function guardAdminChanges(Request $request, array &$validated, ?User $user = null): void
    {
        if (($validated['role'] ?? null) !== 'admin') {
            $validated['staff_role_id'] = null;
        }
        if (! $request->user()->staff_role_id) {
            return;
        }

        $makingAdmin = ($validated['role'] ?? null) === 'admin' && $user?->role !== 'admin';
        $changingRole = $user
            ? (int) ($validated['staff_role_id'] ?? 0) !== (int) $user->staff_role_id
            : ! empty($validated['staff_role_id']);
        $editingAdmin = $user?->role === 'admin';

        abort_if($makingAdmin || $changingRole || $editingAdmin, 403, 'Only a full-access admin can manage admin accounts and roles.');
    }
}
