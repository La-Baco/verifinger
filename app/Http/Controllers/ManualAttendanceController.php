<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\WorkingDay;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ManualAttendanceController extends Controller
{
    protected AttendanceService $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * Display today's student manual attendance management page.
     */
    public function students(Request $request)
    {
        $today = Carbon::today();
        $todayStr = $today->format('Y-m-d');
        $dayOfWeek = $today->dayOfWeekIso;

        $workingDay = WorkingDay::where('day_of_week', $dayOfWeek)->first();
        $holiday = Holiday::forDate($todayStr);

        $classes = SchoolClass::where('status', 'active')->orderBy('grade')->orderBy('name')->get();

        $classId = $request->input('class_id');
        $statusFilter = $request->input('status');
        $search = $request->input('search');

        $query = Student::with(['schoolClass', 'attendances' => function ($q) use ($todayStr) {
            $q->whereDate('attendance_date', $todayStr);
        }])->where('status', 'active');

        if ($classId) {
            $query->where('class_id', $classId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%");
            });
        }

        if ($statusFilter) {
            if ($statusFilter === 'not_checked_in') {
                $query->whereDoesntHave('attendances', function ($q) use ($todayStr) {
                    $q->whereDate('attendance_date', $todayStr);
                });
            } else {
                $query->whereHas('attendances', function ($q) use ($todayStr, $statusFilter) {
                    $q->whereDate('attendance_date', $todayStr)->where('status', $statusFilter);
                });
            }
        }

        $students = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('attendance.manual_students', compact(
            'students',
            'classes',
            'today',
            'workingDay',
            'holiday',
            'classId',
            'statusFilter',
            'search'
        ));
    }

    /**
     * Update or record today's attendance for a student manually.
     */
    public function updateStudent(Request $request, Student $student)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:present,late,sick,permission,absent'],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->attendanceService->recordManualAttendance(
            personType: Student::class,
            personId: $student->id,
            status: $validated['status'],
            checkIn: $validated['check_in'] ?? null,
            checkOut: $validated['check_out'] ?? null,
            notes: $validated['notes'] ?? null,
            userId: auth()->id()
        );

        if (!$result->success) {
            return back()->with('error', $result->message);
        }

        return back()->with('success', $result->message);
    }

    /**
     * Display today's teacher manual attendance management page.
     */
    public function teachers(Request $request)
    {
        $today = Carbon::today();
        $todayStr = $today->format('Y-m-d');
        $dayOfWeek = $today->dayOfWeekIso;

        $workingDay = WorkingDay::where('day_of_week', $dayOfWeek)->first();
        $holiday = Holiday::forDate($todayStr);

        $statusFilter = $request->input('status');
        $search = $request->input('search');

        $query = Teacher::with([
            'attendances' => function ($q) use ($todayStr) {
                $q->whereDate('attendance_date', $todayStr);
            },
            'teacherSchedules' => function ($q) use ($dayOfWeek) {
                $q->where('day_of_week', $dayOfWeek)->where('status', 'active');
            },
        ])->where('status', 'active');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        if ($statusFilter) {
            if ($statusFilter === 'not_checked_in') {
                $query->whereDoesntHave('attendances', function ($q) use ($todayStr) {
                    $q->whereDate('attendance_date', $todayStr);
                });
            } else {
                $query->whereHas('attendances', function ($q) use ($todayStr, $statusFilter) {
                    $q->whereDate('attendance_date', $todayStr)->where('status', $statusFilter);
                });
            }
        }

        $teachers = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('attendance.manual_teachers', compact(
            'teachers',
            'today',
            'workingDay',
            'holiday',
            'statusFilter',
            'search',
            'dayOfWeek'
        ));
    }

    /**
     * Update or record today's attendance for a teacher manually.
     */
    public function updateTeacher(Request $request, Teacher $teacher)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:present,late,sick,permission,absent'],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->attendanceService->recordManualAttendance(
            personType: Teacher::class,
            personId: $teacher->id,
            status: $validated['status'],
            checkIn: $validated['check_in'] ?? null,
            checkOut: $validated['check_out'] ?? null,
            notes: $validated['notes'] ?? null,
            userId: auth()->id()
        );

        if (!$result->success) {
            return back()->with('error', $result->message);
        }

        return back()->with('success', $result->message);
    }
}
