<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\ClassStudent;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassStudentController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'student_id'      => ['required', Rule::exists('users', 'id')->where('role', 'student')],
        ]);

        $class = SchoolClass::withCount('students')->findOrFail($validated['school_class_id']);
        if ($class->capacity && $class->students_count >= $class->capacity) {
            return back()->with('error', "This class is full ({$class->capacity} students).");
        }

        // Re-enrolling a student who previously left re-activates the same row
        ClassStudent::updateOrCreate(
            ['school_class_id' => $class->id, 'student_id' => $validated['student_id']],
            ['status' => 'active', 'enrolled_at' => now()->toDateString(), 'left_at' => null],
        );

        return back()->with('success', 'Student enrolled successfully.');
    }

    /** Unenroll: keep the row (and the history) but mark it as dropped. */
    public function destroy(Request $request, ClassStudent $classStudent)
    {
        $status = in_array($request->input('status'), ['dropped', 'transferred', 'completed'], true)
            ? $request->input('status')
            : 'dropped';

        $classStudent->update(['status' => $status, 'left_at' => now()->toDateString()]);

        return back()->with('success', 'Student removed from class.');
    }
}
