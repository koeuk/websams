<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

class SemesterController extends Controller
{
    public function index(Request $request)
    {
        $semesters = QueryBuilder::for(Semester::class)
            ->allowedFilters(
                AllowedFilter::callback('search', fn ($q, $v) => $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$v}%")
                    ->orWhereHas('academicYear', fn ($q) => $q->where('name', 'like', "%{$v}%"))
                )),
            )
            ->latest('start_date')
            ->paginate($this->limit())
            ->withQueryString();

        return Inertia::render('Semesters/Index', [
            'semesters' => $semesters,
            'filters'   => $request->input('filter', []),
        ]);
    }

    public function create()
    {
        return Inertia::render('Semesters/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|array',
            'name.en'       => 'required|string|max:255',
            'name.km'       => 'nullable|string|max:255',
            'name.zh'       => 'nullable|string|max:255',
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after:start_date',
            'is_current'    => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            Semester::create($validated);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.semesters.index')->with('success', 'Semester created successfully.');
    }

    public function edit(Semester $semester)
    {
        return Inertia::render('Semesters/Edit', [
            'semester' => array_merge($semester->toArray(), [
                'name_translations' => $semester->getTranslations('name'),
            ]),
        ]);
    }

    public function update(Request $request, Semester $semester)
    {
        $validated = $request->validate([
            'name'          => 'required|array',
            'name.en'       => 'required|string|max:255',
            'name.km'       => 'nullable|string|max:255',
            'name.zh'       => 'nullable|string|max:255',
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after:start_date',
            'is_current'    => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            $semester->update($validated);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.semesters.index')->with('success', 'Semester updated successfully.');
    }

    public function delete(Semester $semester)
    {
        return Inertia::render('Semesters/Delete', ['semester' => $semester]);
    }

    public function destroy(Semester $semester)
    {
        DB::beginTransaction();
        try {
            $semester->delete();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.semesters.index')->with('success', 'Semester deleted successfully.');
    }
}
