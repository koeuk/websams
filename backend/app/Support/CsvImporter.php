<?php

namespace App\Support;

use App\Models\ClassStudent;
use App\Models\Course;
use App\Models\Gender;
use App\Models\SchoolClass;
use App\Models\User;
use App\Models\YearLevel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Imports users or enrollments from a CSV file (first row = column names).
 * Rows are matched on email (users) or student + class (enrollments), so
 * re-importing the same file updates instead of duplicating.
 */
class CsvImporter
{
    public const DEFAULT_PASSWORD = '12345678';

    public const COLUMNS = [
        'users' => [
            'role', 'name', 'name_km', 'title', 'email', 'password', 'phone', 'id_number', 'national_id', 'gender',
            'date_of_birth', 'status', 'course_code', 'batch', 'year_level', 'enrollment_date',
            'guardian_name', 'guardian_relationship', 'guardian_phone', 'guardian_email',
            'emergency_contact_name', 'emergency_contact_phone',
            'department', 'qualification', 'employment_type', 'hire_date',
        ],
        'enrollments' => ['student', 'class', 'status'],
    ];

    public const EXAMPLES = [
        'users' => [
            ['student', 'Sok Dara', 'សុខ ដារ៉ា', '', 'dara@example.com', '', '012345678', 'STU20250001', '', 'male',
                '2006-05-14', 'active', 'CS', '2025', '1', '2025-09-01',
                'Sok Sophea', 'mother', '011223344', '', 'Sok Sophea', '011223344', '', '', '', ''],
            ['teacher', 'Chan Sopheak', '', 'Mr.', 'sopheak@example.com', '', '015556677', 'TCH-010', '', 'male',
                '', 'active', '', '', '', '', '', '', '', '', '', '', 'Computer Science', 'M.Sc.', 'full_time', '2024-08-01'],
        ],
        'enrollments' => [
            ['dara@example.com', 'Year 1 - Group A (2025-2026)', 'active'],
            ['STU20250002', '12', ''],
        ],
    ];

    /** @return array{created:int, updated:int, skipped:int, errors:array<int,array{row:int,messages:array}>, dry_run:bool, total:int} */
    public function import(string $type, string $path, bool $dryRun = false): array
    {
        $rows = $this->read($path);
        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => [], 'dry_run' => $dryRun, 'total' => count($rows)];

        DB::beginTransaction();
        try {
            foreach ($rows as $line => $row) {
                $outcome = $type === 'users' ? $this->importUser($row) : $this->importEnrollment($row);
                if (is_array($outcome)) {
                    $result['errors'][] = ['row' => $line, 'messages' => $outcome];
                    $result['skipped']++;
                } else {
                    $result[$outcome]++;
                }
            }
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $result;
    }

    /** @return array<int, array<string,string>> rows keyed by their line number in the file */
    private function read(string $path): array
    {
        $handle = fopen($path, 'r');
        $first = fgets($handle);
        // Strip a UTF-8 BOM (Excel adds one) and detect ; vs , separators
        $first = preg_replace('/^\xEF\xBB\xBF/', '', (string) $first);
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $headers = array_map(fn ($h) => strtolower(trim($h)), str_getcsv($first, $delimiter));

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;
            if (count(array_filter($values, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // blank line
            }
            $values = array_pad(array_slice($values, 0, count($headers)), count($headers), '');
            $rows[$line] = array_map(fn ($v) => trim((string) $v), array_combine($headers, $values));
        }
        fclose($handle);

        return $rows;
    }

    /** @return string|array 'created' / 'updated', or a list of error messages */
    private function importUser(array $row): string|array
    {
        $row = array_map(fn ($v) => $v === '' ? null : $v, $row);
        $existing = isset($row['email']) ? User::withTrashed()->where('email', $row['email'])->first() : null;

        if (auth()->user()?->staff_role_id && ($existing?->role === 'admin' || ($row['role'] ?? null) === 'admin')) {
            return ['Only a full-access admin can manage admin accounts and roles.'];
        }

        $validator = Validator::make($row, [
            'role'                  => 'required|in:admin,teacher,student',
            'name'                  => 'required|string|max:255',
            'email'                 => 'required|email',
            'password'              => 'nullable|string|min:6',
            'id_number'             => ['nullable', 'max:50', Rule::unique('users', 'id_number')->ignore($existing?->id)],
            'national_id'           => ['nullable', 'max:30', Rule::unique('users', 'national_id')->ignore($existing?->id)],
            'title'                 => ['nullable', Rule::in(User::TITLES)],
            'gender'                => ['nullable', Rule::in(Gender::activeCodes())],
            'date_of_birth'         => 'nullable|date',
            'status'                => 'nullable|in:active,inactive,graduated,suspended',
            'course_code'           => 'nullable|exists:courses,code',
            'year_level'            => ['nullable', 'integer', Rule::in(YearLevel::activeLevels())],
            'enrollment_date'       => 'nullable|date',
            'guardian_relationship' => ['nullable', Rule::in(User::GUARDIAN_RELATIONSHIPS)],
            'guardian_email'        => 'nullable|email',
            'employment_type'       => ['nullable', Rule::in(User::EMPLOYMENT_TYPES)],
            'hire_date'             => 'nullable|date',
        ]);
        if ($validator->fails()) {
            return $validator->errors()->all();
        }

        $data = array_intersect_key($row, array_flip(array_diff(self::COLUMNS['users'], ['course_code', 'password'])));
        $data = array_filter($data, fn ($v) => $v !== null); // blanks never wipe existing values
        if ($data['role'] !== 'admin') {
            $data['staff_role_id'] = null;
        }
        if (! empty($row['course_code'])) {
            $data['course_id'] = Course::where('code', $row['course_code'])->value('id');
        }
        if (! empty($row['password'])) {
            $data['password'] = Hash::make($row['password']);
        }

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->update($data);

            return 'updated';
        }

        User::create($data + ['password' => Hash::make(self::DEFAULT_PASSWORD), 'status' => 'active']);

        return 'created';
    }

    private function importEnrollment(array $row): string|array
    {
        $student = User::where('role', 'student')
            ->where(fn ($q) => $q->where('email', $row['student'] ?? '')->orWhere('id_number', $row['student'] ?? ''))
            ->first();
        $classKey = $row['class'] ?? '';
        $class = ctype_digit($classKey)
            ? SchoolClass::find((int) $classKey)
            : SchoolClass::all()->first(fn ($c) => collect($c->getTranslations('name'))->contains($classKey));

        $errors = [];
        if (! $student) {
            $errors[] = "Student \"{$row['student']}\" not found (use email or ID number).";
        }
        if (! $class) {
            $errors[] = "Class \"{$classKey}\" not found (use the class ID or its exact name).";
        }
        $status = $row['status'] ?: 'active';
        if (! in_array($status, ClassStudent::STATUSES, true)) {
            $errors[] = "Unknown status \"{$status}\".";
        }
        if ($errors) {
            return $errors;
        }

        $enrollment = ClassStudent::where('school_class_id', $class->id)->where('student_id', $student->id)->first();
        if (! $enrollment && $status === 'active' && $class->capacity && $class->students()->count() >= $class->capacity) {
            return ["Class \"{$class->name}\" is full ({$class->capacity})."];
        }

        ClassStudent::updateOrCreate(
            ['school_class_id' => $class->id, 'student_id' => $student->id],
            ['status' => $status, 'enrolled_at' => $enrollment?->enrolled_at ?? now(), 'left_at' => $status === 'active' ? null : now()],
        );

        return $enrollment ? 'updated' : 'created';
    }
}
