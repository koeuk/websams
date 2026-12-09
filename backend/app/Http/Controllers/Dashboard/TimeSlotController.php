<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\TimeSlotType;
use App\Http\Controllers\Controller;
use App\Models\TimeSlot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

class TimeSlotController extends Controller
{
    public function index(Request $request)
    {
        $timeSlots = QueryBuilder::for(TimeSlot::class)
            ->allowedFilters(
                AllowedFilter::callback('search', fn ($q, $v) => $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$v}%")
                    ->orWhere('type', 'like', "%{$v}%")
                    ->orWhere('start_time', 'like', "%{$v}%")
                )),
            )
            ->orderBy('start_time')
            ->paginate($this->limit())
            ->withQueryString();

        return Inertia::render('TimeSlots/Index', [
            'timeSlots' => $timeSlots,
            'filters'   => $request->input('filter', []),
            'types'     => TimeSlotType::options(),
        ]);
    }

    public function create()
    {
        return Inertia::render('TimeSlots/Create', [
            'types' => TimeSlotType::options(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|array',
            'name.en'    => 'required|string|max:255',
            'name.km'    => 'nullable|string|max:255',
            'name.zh'    => 'nullable|string|max:255',
            'start_time' => 'required|date_format:H:i',
            'end_time'   => 'required|date_format:H:i|after:start_time',
            'type'       => 'required|string|max:20',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active'  => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            TimeSlot::create($validated);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.time-slots.index')->with('success', 'Time slot created.');
    }

    public function edit(TimeSlot $timeSlot)
    {
        return Inertia::render('TimeSlots/Edit', [
            'timeSlot' => array_merge($timeSlot->toArray(), [
                'name_translations' => $timeSlot->getTranslations('name'),
            ]),
            'types'    => TimeSlotType::options(),
        ]);
    }

    public function update(Request $request, TimeSlot $timeSlot)
    {
        $validated = $request->validate([
            'name'       => 'required|array',
            'name.en'    => 'required|string|max:255',
            'name.km'    => 'nullable|string|max:255',
            'name.zh'    => 'nullable|string|max:255',
            'start_time' => 'required|date_format:H:i',
            'end_time'   => 'required|date_format:H:i|after:start_time',
            'type'       => 'required|string|max:20',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active'  => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            $timeSlot->update($validated);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.time-slots.index')->with('success', 'Time slot updated.');
    }

    public function delete(TimeSlot $timeSlot)
    {
        return Inertia::render('TimeSlots/Delete', ['timeSlot' => $timeSlot]);
    }

    public function destroy(TimeSlot $timeSlot)
    {
        DB::beginTransaction();
        try {
            $timeSlot->delete();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.time-slots.index')->with('success', 'Time slot deleted.');
    }
}
