<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class HolidayController extends Controller
{
    public function index()
    {
        return Inertia::render('Holidays/Index', [
            'holidays' => Holiday::orderByDesc('start_date')->paginate($this->limit())->withQueryString(),
            'types'    => Holiday::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        Holiday::create($this->validated($request));

        return back()->with('success', 'Holiday created.');
    }

    public function update(Request $request, Holiday $holiday)
    {
        $holiday->update($this->validated($request));

        return back()->with('success', 'Holiday updated.');
    }

    public function destroy(Holiday $holiday)
    {
        $holiday->delete();

        return back()->with('success', 'Holiday deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name'       => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'type'       => ['required', Rule::in(Holiday::TYPES)],
        ]);
    }
}
