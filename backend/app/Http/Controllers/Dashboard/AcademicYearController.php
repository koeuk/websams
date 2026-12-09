<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AcademicYearController extends Controller
{
    public function index()
    {
        return Inertia::render('AcademicYears/Index', [
            'academicYears' => AcademicYear::withCount(['semesters', 'classes'])
                ->orderByDesc('start_date')
                ->paginate($this->limit())
                ->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        AcademicYear::create($this->validated($request));

        return back()->with('success', 'Academic year created.');
    }

    public function update(Request $request, AcademicYear $academicYear)
    {
        $academicYear->update($this->validated($request, $academicYear));

        return back()->with('success', 'Academic year updated.');
    }

    public function destroy(AcademicYear $academicYear)
    {
        if ($academicYear->classes()->exists() || $academicYear->semesters()->exists()) {
            return back()->with('error', 'This academic year still has classes or semesters. Move or delete them first.');
        }

        $academicYear->delete();

        return back()->with('success', 'Academic year deleted.');
    }

    private function validated(Request $request, ?AcademicYear $year = null): array
    {
        return $request->validate([
            'name'       => ['required', 'regex:/^\d{4}-\d{4}$/', Rule::unique('academic_years', 'name')->ignore($year?->id)],
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after:start_date',
            'is_current' => 'boolean',
        ]);
    }
}
