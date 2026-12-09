<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $attendance = QueryBuilder::for(Attendance::class)
            ->allowedFilters(
                AllowedFilter::exact('class_subject_id'),
                AllowedFilter::callback('date_from', fn ($q, $v) => $q->where('date', '>=', $v)),
                AllowedFilter::callback('date_to',   fn ($q, $v) => $q->where('date', '<=', $v)),
                AllowedFilter::exact('status'),
                AllowedFilter::callback('search', fn ($q, $v) => $q->where(fn ($q) => $q
                    ->where('status', 'like', "%{$v}%")
                    ->orWhere('remarks', 'like', "%{$v}%")
                    ->orWhereHas('classSubject.schoolClass', fn ($q) => $q->where('name', 'like', "%{$v}%"))
                    ->orWhereHas('classSubject.subject', fn ($q) => $q->where('name', 'like', "%{$v}%")->orWhere('code', 'like', "%{$v}%"))
                )),
            )
            ->with(['classSubject.subject', 'classSubject.schoolClass', 'timeSlot'])
            ->withExists('excuseRequest')
            ->where('student_id', $request->user()->id)
            ->latest('date')
            ->paginate(20);

        return response()->json($attendance);
    }
}
