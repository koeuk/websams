# WebSAMS — Web-Based Student Attendance Management System

**Author:** KOS KOEUK  
**Degree:** Bachelor of Information Technology in Software Engineering (BIT-SE)  
**University:** BELTEI International University, Phnom Penh, Cambodia  
**Supervisor:** Mr. RASMEY YIM  
**Year:** 2026

---

## Project Structure

```
WebSAMS/
├── backend/              Laravel 13 + Inertia.js + Vue 3   → http://localhost:8000
├── teacher/              Nuxt 3 + shadcn-vue               → http://localhost:3001
├── student/              Nuxt 3 + shadcn-vue               → http://localhost:3002
├── CLAUDE.md             ← this file
├── WebSAMS-Overview.md   full feature/schema docs
└── THESIS.md             full bachelor's thesis document
```

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13 (PHP 8.3) |
| Admin frontend | Inertia.js 3 + Vue 3.5 (built into backend) |
| Teacher/Student frontend | Nuxt 3.16 |
| UI components | shadcn-nuxt, Reka-UI, Radix-Vue |
| Styling | TailwindCSS 4.2 |
| Icons | Lucide Icons |
| Charts | Chart.js + vue-chartjs |
| Database (dev) | SQLite |
| Database (prod) | MySQL / PostgreSQL |
| Admin auth | Laravel session-based |
| API auth | Laravel Sanctum (token-based) |

---

## How to Run

```bash
# Terminal 1 — Laravel backend + admin panel
cd backend && php artisan serve                 # http://localhost:8000

# Terminal 2 — Vite (admin panel hot reload)
cd backend && npm run dev

# Terminal 3 — Teacher frontend
cd teacher && npm run dev                       # http://localhost:3001

# Terminal 4 — Student frontend
cd student && npm run dev                       # http://localhost:3002
```

### Fresh database

```bash
cd backend && php artisan migrate:fresh --seed
```

---

## Test Credentials (all passwords: `12345678`)

| Role | Email |
|---|---|
| Admin | admin@gmail.com |
| Teacher 1–5 | teacher1@gmail.com … teacher5@gmail.com |
| Student 1–5 | student1@gmail.com … student5@gmail.com |

---

## Roles & Portals

### Admin — `http://localhost:8000/admin/*` (session auth)
- Dashboard with live stats
- CRUD: Users, Courses, Subjects, Classes, Schedules, Semesters, Time Slots, Settings
- View/filter/export all attendance records
- Generate reports
- Staff roles limit admin access by section. Admins without a staff role have full access; only they can manage roles and admin accounts. Assign a staff role through the user form. Attendance management includes attendance viewing. Enrollment CSV imports require both user and academic management permissions.

### Teacher — `http://localhost:3001` (Sanctum token)
- Dashboard (today's schedule)
- My classes + student roster
- Mark attendance manually (check-off roster)
- Generate attendance token session (time-limited code for students)
- Review / approve / reject excuse requests
- Post announcements
- Notifications

### Student — `http://localhost:3002` (Sanctum token)
- Dashboard (attendance summary %)
- Attendance history (filter by subject / date)
- Submit attendance token to mark present
- Submit / track excuse requests
- View announcements
- Notifications + profile

---

## Key Feature: Token-Based Attendance

1. Teacher creates an attendance session → system generates a short alphanumeric token (valid 15–120 min)
2. Teacher displays the token (projected or verbal)
3. Student opens the student portal → Attend page → submits the token
4. System validates: token not expired, student enrolled in that class, not already marked
5. Attendance record created as `present`

---

## Database — 18 Migrations (all `create_*`, no `add_column_*`)

Migration order matters — `time_slots` runs before `attendances` and `schedules`.

| Migration file | Table |
|---|---|
| `0001_01_01_000000_create_users_table` | users, password_reset_tokens, sessions |
| `0001_01_01_000001_create_cache_table` | cache |
| `0001_01_01_000002_create_jobs_table` | jobs |
| `2026_04_07_044049_create_time_slots_table` | time_slots |
| `2026_04_07_044050_create_courses_table` | courses |
| `2026_04_07_044050_create_school_classes_table` | school_classes |
| `2026_04_07_044051_create_subjects_table` | subjects |
| `2026_04_07_044052_create_class_subject_table` | class_subject |
| `2026_04_07_044053_create_class_student_table` | class_student |
| `2026_04_07_044054_create_attendances_table` | attendances |
| `2026_04_07_045201_create_notifications_table` | notifications |
| `2026_04_07_045201_create_schedules_table` | schedules |
| `2026_04_07_050201_create_personal_access_tokens_table` | personal_access_tokens |
| `2026_04_07_054432_create_semesters_table` | semesters |
| `2026_04_07_100730_create_settings_table` | settings |
| `2026_04_20_075205_create_announcements_table` | announcements |
| `2026_04_20_075205_create_excuse_requests_table` | excuse_requests |
| `2026_04_20_075205_create_qr_sessions_table` | qr_sessions (attendance tokens) |

---

## Key Database Entities

### users
All roles in one table. Role field: `admin | teacher | student`.

| Field | Notes |
|---|---|
| role | enum: admin, teacher, student |
| phone, year_level | general |
| id_number | unique, e.g. STU-2025-001 |
| gender, date_of_birth, address, profile_photo | profile |
| status | active, inactive, graduated, suspended |
| guardian_name, guardian_phone, enrollment_date | students only |
| department, qualification, hire_date | teachers only |

### attendances
Unique constraint: `(class_subject_id, student_id, date, time_slot_id)` — named `attendance_unique`.

| Field | Notes |
|---|---|
| class_subject_id | FK → class_subject |
| student_id | FK → users |
| date | attendance date |
| time_slot_id | FK → time_slots |
| status | present, absent, late, excused |
| recorded_by | FK → users (teacher) |

### schedules
`day_of_week` is `string(10)` — supports mon/tue/wed/thu/fri/sat/sun.  
Uses `time_slot_id` FK instead of raw start/end time columns.

### time_slots (predefined seed data)
| Name | Time | Type |
|---|---|---|
| Morning 1 | 08:00–09:30 | morning |
| Morning 2 | 10:00–11:30 | morning |
| Afternoon 1 | 13:00–14:30 | afternoon |
| Afternoon 2 | 15:00–17:00 | afternoon |
| Evening 1 | 17:30–19:00 | evening |
| Evening 2 | 19:30–20:30 | evening |

---

## API Endpoints

Base URL: `http://localhost:8000/api`  
Auth header: `Authorization: Bearer <token>`

### Public
| Method | Endpoint | Description |
|---|---|---|
| POST | `/login` | Returns token + user (rate limited: 5/min) |
| GET | `/branding`, `/locales`, `/teacher/locales`, `/student/locales` | Branding + enabled languages |

### Authenticated (any role)
| Method | Endpoint | Description |
|---|---|---|
| POST | `/logout` | Revoke current token |
| GET | `/user` | Authenticated user |

### Teacher (`/api/teacher/*`, `role:teacher`)
| Method | Endpoint | Description |
|---|---|---|
| GET | `/dashboard` | Today's schedule |
| GET / POST | `/profile` | View profile / update phone, address, photo (multipart) |
| PUT | `/password` | Change password (signs out other devices) |
| GET | `/classes` | Assigned class-subjects |
| GET | `/classes/{classSubject}/students` | Students in class |
| GET | `/time-slots` | All time slots |
| GET / POST | `/attendance` | List / mark attendance (manual) |
| POST | `/qr-sessions` | Create attendance token session |
| DELETE | `/qr-sessions/{qrSession}` | Deactivate token session |
| GET | `/excuse-requests` | Excuse requests for own classes |
| PUT | `/excuse-requests/{excuseRequest}/review` | `status: approved\|rejected` (+ `reviewer_note`) |
| GET / POST | `/announcements` | List / create |
| PUT / DELETE | `/announcements/{announcement}` | Update / delete |
| GET | `/notifications` | Notifications |
| PUT | `/notifications/{notification}/read` | Mark read |
| POST | `/notifications/read-all` | Mark all read |

### Student (`/api/student/*`, `role:student`)
| Method | Endpoint | Description |
|---|---|---|
| GET | `/dashboard` | Attendance summary % |
| GET / POST | `/profile` | View profile / update phone, address, photo (multipart) |
| PUT | `/password` | Change password (signs out other devices) |
| GET | `/attendance` | Own attendance history |
| POST | `/attend` | Submit token → mark present (rate limited: 10/min) |
| GET / POST | `/excuse-requests` | Own requests / submit new |
| GET | `/announcements` | Announcements |
| GET | `/notifications` | Notifications |
| PUT | `/notifications/{notification}/read` | Mark read |

---

## Admin Web Routes (`/admin/*`)

| Path | Description |
|---|---|
| `/login` | Admin login |
| `/admin/dashboard` | Live stats dashboard |
| `/admin/users` | Users CRUD |
| `/admin/staff-roles` | Staff role CRUD and permission selection (full-access admins only) |
| `/admin/courses` | Courses CRUD |
| `/admin/subjects` | Subjects CRUD |
| `/admin/classes` | Classes CRUD |
| `/admin/classes/{id}` | Class detail (assign teachers, enroll students) |
| `/admin/attendance` | View/filter all attendance (+ Clear filter, Export CSV/PDF buttons) |
| `/admin/attendance/export?format=csv\|pdf` | Export with the same `filter[...]` params as the list |
| `/admin/bulk-attendance` | Bulk mark attendance |
| `/admin/schedules` | Schedules CRUD |
| `/admin/semesters` | Semesters CRUD |
| `/admin/time-slots` | Time slots CRUD |
| `/admin/reports` | Generate reports |
| `/admin/notifications` | Notifications |
| `/admin/settings` | System settings |
| `/admin/student-tracking` | Per-student attendance tracking |

---

## Backend File Layout

```
backend/
├── app/Enums/                     AttendanceStatus, DayOfWeek, Gender, TimeSlotType, UserStatus, YearLevel
├── app/Http/Controllers/
│   ├── Auth/LoginController.php   admin session login
│   ├── Dashboard/                 admin (Inertia): Dashboard, User, Course, Subject, SchoolClass,
│   │                              ClassSubject, ClassStudent, Attendance (+export), BulkAttendance,
│   │                              Schedule, Semester, TimeSlot, Report, StudentTracking,
│   │                              Notification, Setting, Profile
│   └── Api/
│       ├── AuthController.php     login / logout / user
│       ├── AccountController.php  profile update + password change (teacher & student)
│       ├── Teacher/               Dashboard, Profile, Class, Attendance, QrSession,
│       │                          ExcuseRequest, Announcement, Notification
│       └── Student/               Dashboard, Profile, Attendance, QrAttend,
│                                  ExcuseRequest, Announcement
├── app/Http/Middleware/           HandleInertiaRequests, EnsureUserHasRole (`role:`)
├── app/Models/                    15 models + Concerns/ (shared traits)
├── resources/js/
│   ├── Layouts/AdminLayout.vue
│   ├── Components/                Pagination, FlashMessage, Modal, Forms/, ui/ (shadcn)
│   ├── locale/km.json, zh.json    admin translations (keys are the English text)
│   └── Pages/                     one folder per admin section
├── resources/views/exports/attendance.blade.php   PDF export template (dompdf)
├── routes/web.php                 admin routes (session auth)
├── routes/api.php                 API routes (Sanctum)
├── tests/Feature/                 Auth, RoleAccess, TokenAttendance, ExcuseRequest,
│                                  AttendanceExport, Account
├── tests/Concerns/BuildsSchoolData.php   test fixtures (users, class-subjects, sessions)
└── database/
    ├── migrations/                18 clean create_* migrations
    └── seeders/DatabaseSeeder.php 1 admin + 5 teachers + 5 students
```

Teacher/student apps: pages in `pages/`, shared helpers in `composables/` (`useApi`, `useAuth`, `__` for i18n), translations in `locale/{en,km,zh}.json`, profile editing in `components/AccountSettings.vue`.

---

## Testing

```bash
cd backend && php artisan test
```

Tests run against a separate MySQL database `websams_test` (set in `phpunit.xml`; the local PHP has no SQLite driver). Create it once with `CREATE DATABASE websams_test;`. Never point tests at the real `websams` database — `RefreshDatabase` wipes it.

---

## Seed Data Summary

| Type | Count | Details |
|---|---|---|
| Admin | 1 | admin@gmail.com |
| Teachers | 5 | teacher1–5@gmail.com |
| Students | 5 | student1–5@gmail.com |
| Courses | 3 | Computer Science, Mathematics, English |
| Subjects | 5 | CS101, CS102, MATH101, MATH102, ENG101 |
| Classes | 3 | Year 1-A, Year 1-B, Year 2-A |
| Class-subjects | 5 | One unique teacher per class-subject |
| Enrollments | 5 | 2 in Year 1-A, 2 in Year 1-B, 1 in Year 2-A |
| Time slots | 6 | Morning×2, Afternoon×2, Evening×2 |
| Semesters | 2 | Semester 1 & 2, AY 2025-2026 |
| Schedules | ~14 | Weekday mornings + weekend + evening slots |
| Attendance | ~varies | Sample data for the past 7 days |
