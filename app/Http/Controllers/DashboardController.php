<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Display the application dashboard.
     */
    public function index()
    {
        if (Auth::user()?->isOperator()) {
            return redirect()->route('fingerprint.attendance');
        }

        $now = Carbon::now();
        $dayOfWeek = $now->dayOfWeekIso;

        $totalStudents = Student::where('status', 'active')->count();
        $totalTeachers = Teacher::where('status', 'active')->count();
        $totalClasses = SchoolClass::where('status', 'active')->count();
        $totalSchedules = TeacherSchedule::where('status', 'active')->count();

        $todayTeachingTeachers = TeacherSchedule::with('teacher')
            ->where('day_of_week', $dayOfWeek)
            ->where('type', TeacherSchedule::TYPE_TEACHING)
            ->where('status', 'active')
            ->get();

        $todayDutyTeachers = TeacherSchedule::with('teacher')
            ->where('day_of_week', $dayOfWeek)
            ->where('type', TeacherSchedule::TYPE_DUTY)
            ->where('status', 'active')
            ->get();

        $days = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
        $todayDayName = $days[$dayOfWeek] ?? 'Hari Ini';

        return view('dashboard', compact(
            'totalStudents',
            'totalTeachers',
            'totalClasses',
            'totalSchedules',
            'todayTeachingTeachers',
            'todayDutyTeachers',
            'todayDayName'
        ));
    }
}
