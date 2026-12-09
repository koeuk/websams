<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Attendance Report</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
    h1 { font-size: 16px; margin: 0 0 4px; }
    .meta { color: #64748b; margin-bottom: 12px; }
    .summary span { margin-right: 14px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
    th { background: #f1f5f9; }
    .present { color: #15803d; } .absent { color: #b91c1c; }
    .late { color: #b45309; } .excused { color: #1d4ed8; }
</style>
</head>
<body>
    <h1>Attendance Report</h1>
    <div class="meta">
        Generated {{ now()->format('Y-m-d H:i') }}
        @if (!empty($filters['date_from']) || !empty($filters['date_to']))
            · Period: {{ $filters['date_from'] ?? '…' }} to {{ $filters['date_to'] ?? '…' }}
        @endif
        · {{ $records->count() }} records
    </div>
    @php $counts = $records->groupBy(fn ($r) => $status($r))->map->count(); @endphp
    <div class="summary">
        @foreach (['present', 'absent', 'late', 'excused'] as $s)
            <span class="{{ $s }}">{{ ucfirst($s) }}: {{ $counts[$s] ?? 0 }}</span>
        @endforeach
    </div>
    <table>
        <thead>
            <tr>
                <th>Date</th><th>Time Slot</th><th>Student ID</th><th>Student</th>
                <th>Class</th><th>Subject</th><th>Status</th><th>Recorded By</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $r)
                <tr>
                    <td>{{ $r->date?->format('Y-m-d') }}</td>
                    <td>{{ $r->timeSlot?->name }}</td>
                    <td>{{ $r->student?->id_number }}</td>
                    <td>{{ $r->student?->name }}</td>
                    <td>{{ $r->classSubject?->schoolClass?->name }}</td>
                    <td>{{ $r->classSubject?->subject?->name }}</td>
                    <td class="{{ $status($r) }}">{{ ucfirst($status($r)) }}</td>
                    <td>{{ $r->recorder?->name }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No records match the selected filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
