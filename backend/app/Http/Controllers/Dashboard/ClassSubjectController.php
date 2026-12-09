<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassSubjectController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => ['required', Rule::exists('users', 'id')->where('role', 'teacher')],
            'semester_id'      => 'nullable|exists:semesters,id',
            'planned_sessions' => 'nullable|integer|min:1|max:500',
        ]);

        $duplicate = ClassSubject::where('school_class_id', $validated['school_class_id'])
            ->where('subject_id', $validated['subject_id'])
            ->where('semester_id', $validated['semester_id'] ?? null)
            ->exists();
        if ($duplicate) {
            return back()->with('error', 'This subject is already assigned to the class for that semester.');
        }

        ClassSubject::create($validated);

        return back()->with('success', 'Subject assigned successfully.');
    }

    public function destroy(ClassSubject $classSubject)
    {
        $classSubject->delete();

        return back()->with('success', 'Subject assignment removed.');
    }
}
