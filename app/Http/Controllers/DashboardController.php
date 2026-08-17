<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use App\Services\Fingerprint\FingerprintClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    /**
     * Display the application dashboard for Admin or Operator (Phase 23, 27, & Lazy ZK4500).
     */
    public function index()
    {
        $user = Auth::user();
        $now = Carbon::now();
        $today = $now->format('Y-m-d');
        $dayOfWeek = $now->dayOfWeekIso;

        // 1. Data Master Counts (Cached for 30s)
        $totalStudents = Cache::remember('count_active_students', 30, fn() => Student::where('status', 'active')->count());
        $totalTeachers = Cache::remember('count_active_teachers', 30, fn() => Teacher::where('status', 'active')->count());
        $totalClasses = Cache::remember('count_active_classes', 30, fn() => SchoolClass::where('status', 'active')->count());

        // 2. Today's Student Attendance Breakdown (Lightweight column select)
        $studentAttendances = Attendance::where('attendable_type', Student::class)
            ->whereDate('attendance_date', $today)
            ->get(['id', 'status']);

        $studentStats = [
            'present' => $studentAttendances->where('status', 'present')->count(),
            'late' => $studentAttendances->where('status', 'late')->count(),
            'sick' => $studentAttendances->where('status', 'sick')->count(),
            'permission' => $studentAttendances->where('status', 'permission')->count(),
            'absent' => $studentAttendances->where('status', 'absent')->count(),
        ];
        $studentRecordedCount = $studentAttendances->count();
        $studentStats['unrecorded'] = max(0, $totalStudents - $studentRecordedCount);

        // 3. Today's Teacher Attendance Breakdown (Scheduled duty/teaching teachers)
        $scheduledTeacherIds = TeacherSchedule::where('day_of_week', $dayOfWeek)
            ->where('status', 'active')
            ->pluck('teacher_id')
            ->unique()
            ->toArray();

        $totalScheduledTeachers = count($scheduledTeacherIds);

        $teacherAttendances = Attendance::where('attendable_type', Teacher::class)
            ->whereDate('attendance_date', $today)
            ->get(['id', 'status']);

        $teacherStats = [
            'present' => $teacherAttendances->where('status', 'present')->count(),
            'late' => $teacherAttendances->where('status', 'late')->count(),
            'sick' => $teacherAttendances->where('status', 'sick')->count(),
            'permission' => $teacherAttendances->where('status', 'permission')->count(),
            'absent' => $teacherAttendances->where('status', 'absent')->count(),
        ];
        $teacherRecordedCount = $teacherAttendances->count();
        $teacherStats['unrecorded'] = max(0, $totalScheduledTeachers - $teacherRecordedCount);

        // 4. Combined Stats for Operator
        $combinedStats = [
            'present' => $studentStats['present'] + $teacherStats['present'],
            'late' => $studentStats['late'] + $teacherStats['late'],
            'unrecorded' => $studentStats['unrecorded'] + $teacherStats['unrecorded'],
        ];

        // 5. Recent Activities (Latest 10 attendance records with eager loaded relations)
        $recentActivities = Attendance::with([
            'attendable' => function ($morphTo) {
                $morphTo->morphWith([
                    Student::class => ['schoolClass:id,name'],
                ]);
            },
        ])
        ->whereDate('attendance_date', $today)
        ->latest('updated_at')
        ->take(10)
        ->get();

        // 6. Day names
        $days = [
            1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
            5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
        ];
        $todayDayName = $days[$dayOfWeek] ?? 'Hari Ini';
        $todayDateFormatted = $now->translatedFormat('d F Y');

        return view('dashboard', compact(
            'user',
            'totalStudents',
            'totalTeachers',
            'totalClasses',
            'studentStats',
            'teacherStats',
            'combinedStats',
            'recentActivities',
            'todayDayName',
            'todayDateFormatted'
        ));
    }
}
