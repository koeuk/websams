<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Models\YearLevel;
use App\Models\AcademicYear;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class SchoolClassController extends Controller
{
    public function index(Request $request)
    {
        $classes = QueryBuilder::for(SchoolClass::class)
            ->with(['course:id,name', 'homeroomTeacher:id,name'])
            ->withCount(['subjects', 'students'])
            ->allowedFilters(
                AllowedFilter::callback('search', fn ($q, $v) => $q->where('name', 'like', "%{$v}%")),
            )
            ->latest()
            ->paginate($this->limit())
            ->withQueryString();

        return Inertia::render('Classes/Index', [
            'classes' => $classes,
            'filters' => $request->input('filter', []),
            'options' => [
                'courses'       => Course::orderBy('code')->get(['id', 'name', 'code']),
                'teachers'      => User::where('role', 'teacher')->orderBy('name')->get(['id', 'name']),
                'academicYears' => AcademicYear::orderByDesc('start_date')->pluck('name'),
                'yearLevels'    => YearLevel::options(),
            ],
        ]);
    }

    public function create()
    {
        return Inertia::render('Classes/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|array',
            'name.en'       => 'required|string|max:255',
            'name.km'       => 'nullable|string|max:255',
            'name.zh'       => 'nullable|string|max:255',
            'section'       => 'nullable|string|max:50',
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'course_id'           => 'nullable|exists:courses,id',
            'year_level'          => ['nullable', 'integer', Rule::in(YearLevel::activeLevels())],
            'capacity'            => 'nullable|integer|min:1|max:1000',
            'homeroom_teacher_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'teacher')],
        ]);

        DB::beginTransaction();
        try {
            SchoolClass::create($validated);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.classes.index')->with('success', 'Class created successfully.');
    }

    public function show(SchoolClass $class)
    {
        $class->load(['subjects.subject', 'subjects.teacher', 'subjects.semester', 'students', 'course:id,name', 'homeroomTeacher:id,name']);

        return Inertia::render('Classes/Show', [
            'schoolClass'       => $class,
            'availableSubjects' => Subject::all(['id', 'name', 'code']),
            'availableTeachers' => User::where('role', 'teacher')->get(['id', 'name', 'email']),
            'availableSemesters' => Semester::where('academic_year_id', $class->academic_year_id)->orderBy('start_date')->get(),
            'availableStudents' => User::where('role', 'student')
                ->whereNotIn('id', $class->students->pluck('id'))
                ->get(['id', 'name', 'email']),
        ]);
    }

    public function edit(SchoolClass $class)
    {
        return Inertia::render('Classes/Edit', [
            'schoolClass' => array_merge($class->toArray(), [
                'name_translations' => $class->getTranslations('name'),
            ]),
        ]);
    }

    public function update(Request $request, SchoolClass $class)
    {
        $validated = $request->validate([
            'name'          => 'required|array',
            'name.en'       => 'required|string|max:255',
            'name.km'       => 'nullable|string|max:255',
            'name.zh'       => 'nullable|string|max:255',
            'section'       => 'nullable|string|max:50',
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'course_id'           => 'nullable|exists:courses,id',
            'year_level'          => ['nullable', 'integer', Rule::in(YearLevel::activeLevels())],
            'capacity'            => 'nullable|integer|min:1|max:1000',
            'homeroom_teacher_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'teacher')],
        ]);

        DB::beginTransaction();
        try {
            $class->update($validated);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.classes.index')->with('success', 'Class updated successfully.');
    }

    public function delete(SchoolClass $class)
    {
        return Inertia::render('Classes/Delete', ['schoolClass' => $class]);
    }

    public function destroy(SchoolClass $class)
    {
        DB::beginTransaction();
        try {
            $class->delete();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.classes.index')->with('success', 'Class deleted successfully.');
    }
}
