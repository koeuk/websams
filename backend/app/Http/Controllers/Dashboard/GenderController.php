<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Gender;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class GenderController extends Controller
{
    public function index()
    {
        $usage = User::whereNotNull('gender')->selectRaw('gender, count(*) as total')->groupBy('gender')->pluck('total', 'gender');

        return Inertia::render('Genders/Index', [
            'genders' => Gender::orderBy('sort_order')->get()->map(fn (Gender $gender) => $gender->toArray() + [
                'name_translations' => $gender->getTranslations('name'),
                'users'             => (int) ($usage[$gender->code] ?? 0),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        Gender::create($this->validated($request) + ['is_system' => false]);

        return back()->with('success', 'Gender created.');
    }

    public function update(Request $request, Gender $gender)
    {
        $data = $this->validated($request, $gender);

        // Built-in genders keep their code: existing users and seed data use it
        if ($gender->is_system) {
            unset($data['code']);
        }
        // Renaming the code of a gender in use would orphan those users
        if (isset($data['code']) && $data['code'] !== $gender->code && User::where('gender', $gender->code)->exists()) {
            return back()->withErrors(['code' => 'This gender is assigned to users, so its code cannot change.']);
        }

        $gender->update($data);

        return back()->with('success', 'Gender updated.');
    }

    public function destroy(Gender $gender)
    {
        if ($gender->is_system) {
            return back()->with('error', 'Built-in genders cannot be deleted. Deactivate it instead.');
        }
        if (User::where('gender', $gender->code)->exists()) {
            return back()->with('error', 'This gender is assigned to users. Deactivate it instead.');
        }

        $gender->delete();

        return back()->with('success', 'Gender deleted.');
    }

    private function validated(Request $request, ?Gender $gender = null): array
    {
        return $request->validate([
            'code'       => ['required', 'string', 'max:20', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('genders', 'code')->ignore($gender?->id)],
            'name'       => 'required|array',
            'name.en'    => 'required|string|max:50',
            'name.km'    => 'nullable|string|max:50',
            'name.zh'    => 'nullable|string|max:50',
            'is_active'  => 'boolean',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
    }
}
