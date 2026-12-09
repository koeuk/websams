<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\YearLevel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class YearLevelController extends Controller
{
    public function index()
    {
        return Inertia::render('YearLevels/Index', [
            'yearLevels' => YearLevel::orderBy('sort_order')->orderBy('level')->get()->map(fn (YearLevel $yearLevel) => $yearLevel->toArray() + [
                'name_translations' => $yearLevel->getTranslations('name'),
            ] + $yearLevel->usage()),
        ]);
    }

    public function store(Request $request)
    {
        YearLevel::create($this->validated($request));

        return back()->with('success', 'Year level created.');
    }

    public function update(Request $request, YearLevel $yearLevel)
    {
        $data = $this->validated($request, $yearLevel);

        // Changing the number of a level in use would move those students and classes
        if ((int) $data['level'] !== $yearLevel->level && array_sum($yearLevel->usage()) > 0) {
            return back()->withErrors(['level' => 'This level is used by students or classes, so its number cannot change.']);
        }

        $yearLevel->update($data);

        return back()->with('success', 'Year level updated.');
    }

    public function destroy(YearLevel $yearLevel)
    {
        if (array_sum($yearLevel->usage()) > 0) {
            return back()->with('error', 'This year level is used by students or classes. Deactivate it instead.');
        }

        $yearLevel->delete();

        return back()->with('success', 'Year level deleted.');
    }

    private function validated(Request $request, ?YearLevel $yearLevel = null): array
    {
        return $request->validate([
            'level'      => ['required', 'integer', 'min:0', 'max:20', Rule::unique('year_levels', 'level')->ignore($yearLevel?->id)],
            'name'       => 'required|array',
            'name.en'    => 'required|string|max:50',
            'name.km'    => 'nullable|string|max:50',
            'name.zh'    => 'nullable|string|max:50',
            'is_active'  => 'boolean',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
    }
}
