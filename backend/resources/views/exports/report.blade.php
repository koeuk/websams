<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Attendance Report</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
    h1 { font-size: 16px; margin: 0 0 4px; }
    h2 { font-size: 12px; margin: 18px 0 4px; }
    .meta { color: #64748b; margin-bottom: 10px; }
    .summary span { margin-right: 14px; }
    table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
    th { background: #f1f5f9; }
    td.num, th.num { text-align: right; }
    .no { color: #b91c1c; font-weight: bold; } .yes { color: #15803d; }
    .half { width: 49%; display: inline-block; vertical-align: top; }
    .signatures { margin-top: 40px; }
    .signatures div { display: inline-block; width: 30%; margin-right: 3%; border-top: 1px solid #94a3b8; padding-top: 4px; color: #64748b; }
</style>
</head>
<body>
    <h1>{{ \App\Models\Setting::get('university_name', 'BELTEI International University') }} — Attendance Report</h1>
    <div class="meta">
        Period: {{ $period['from'] }} to {{ $period['to'] }}
        @if ($semester) · {{ $semester->name }} @endif
        · Generated {{ now()->format('Y-m-d H:i') }}
    </div>
    <div class="summary">
        <span>Records: {{ $overall['total'] }}</span>
        <span>Present: {{ $overall['present'] }}</span>
        <span>Late: {{ $overall['late'] }}</span>
        <span>Absent: {{ $overall['absent'] }}</span>
        <span>Excused: {{ $overall['excused'] }}</span>
        <span><strong>Rate: {{ $overall['rate'] }}%</strong></span>
    </div>

    <h2>Exam eligibility ({{ $eligibility->where('eligible', false)->count() }} not eligible of {{ $eligibility->count() }})</h2>
    <table>
        <thead><tr><th>Student ID</th><th>Student</th><th>Class</th><th>Subject</th><th class="num">Sessions</th><th class="num">Rate</th><th class="num">Minimum</th><th>Eligible</th></tr></thead>
        <tbody>
        @foreach ($eligibility as $row)
            <tr>
                <td>{{ $row['id_number'] }}</td><td>{{ $row['student'] }}</td><td>{{ $row['class'] }}</td><td>{{ $row['subject'] }}</td>
                <td class="num">{{ $row['total'] }}</td><td class="num">{{ $row['rate'] }}%</td><td class="num">{{ $row['minimum'] }}%</td>
                <td class="{{ $row['eligible'] ? 'yes' : 'no' }}">{{ $row['eligible'] ? 'Yes' : 'No' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div>
        <div class="half">
            <h2>By weekday</h2>
            <table>
                <thead><tr><th>Day</th><th class="num">Records</th><th class="num">Absent</th><th class="num">Late</th><th class="num">Rate</th></tr></thead>
                <tbody>@foreach ($patterns['weekday'] as $row)<tr><td>{{ $row['label'] }}</td><td class="num">{{ $row['total'] }}</td><td class="num">{{ $row['absent'] }}</td><td class="num">{{ $row['late'] }}</td><td class="num">{{ $row['rate'] }}%</td></tr>@endforeach</tbody>
            </table>
        </div>
        <div class="half" style="margin-left: 2%;">
            <h2>By time slot</h2>
            <table>
                <thead><tr><th>Time slot</th><th class="num">Records</th><th class="num">Absent</th><th class="num">Late</th><th class="num">Rate</th></tr></thead>
                <tbody>@foreach ($patterns['timeSlot'] as $row)<tr><td>{{ $row['label'] }}</td><td class="num">{{ $row['total'] }}</td><td class="num">{{ $row['absent'] }}</td><td class="num">{{ $row['late'] }}</td><td class="num">{{ $row['rate'] }}%</td></tr>@endforeach</tbody>
            </table>
        </div>
    </div>

    <h2>Students</h2>
    <table>
        <thead><tr><th>Student ID</th><th>Student</th><th class="num">Total</th><th class="num">Present</th><th class="num">Late</th><th class="num">Absent</th><th class="num">Excused</th><th class="num">Rate</th></tr></thead>
        <tbody>
        @foreach ($studentSummary as $row)
            <tr>
                <td>{{ $row['student']?->id_number }}</td><td>{{ $row['student']?->name }}</td>
                <td class="num">{{ $row['total'] }}</td><td class="num">{{ $row['present'] }}</td><td class="num">{{ $row['late'] }}</td>
                <td class="num">{{ $row['absent'] }}</td><td class="num">{{ $row['excused'] }}</td><td class="num">{{ $row['rate'] }}%</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="signatures">
        <div>Prepared by</div><div>Head of Department</div><div>Registrar</div>
    </div>
</body>
</html>
