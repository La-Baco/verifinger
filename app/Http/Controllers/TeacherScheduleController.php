<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use App\Models\WorkingDay;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherScheduleController extends Controller
{
    /**
     * Display a listing of the teacher schedules with day-by-day summary.
     */
    public function index(Request $request)
    {
        $query = TeacherSchedule::with('teacher');

        if ($request->filled('day_of_week')) {
            $query->where('day_of_week', $request->day_of_week);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        $schedules = $query->orderBy('day_of_week')
            ->orderBy('type')
            ->paginate(20)
            ->withQueryString();

        $teachers = Teacher::orderBy('name')->get();
        $workingDays = WorkingDay::orderBy('day_of_week')->get();

        // Calculate summary for each day (1..6 or 1..7)
        $dailySummary = [];
        for ($day = 1; $day <= 7; $day++) {
            $teachingCount = TeacherSchedule::where('day_of_week', $day)
                ->where('type', TeacherSchedule::TYPE_TEACHING)
                ->where('status', 'active')
                ->count();

            $dutyCount = TeacherSchedule::where('day_of_week', $day)
                ->where('type', TeacherSchedule::TYPE_DUTY)
                ->where('status', 'active')
                ->count();

            $dayNames = [
                1 => 'Senin',
                2 => 'Selasa',
                3 => 'Rabu',
                4 => 'Kamis',
                5 => 'Jumat',
                6 => 'Sabtu',
                7 => 'Minggu',
            ];

            $dailySummary[$day] = [
                'day_name' => $dayNames[$day],
                'teaching_count' => $teachingCount,
                'duty_count' => $dutyCount,
            ];
        }

        return view('academics.teacher_schedules.index', compact(
            'schedules',
            'teachers',
            'workingDays',
            'dailySummary'
        ));
    }

    /**
     * Show the form for creating a new teacher schedule.
     */
    public function create()
    {
        $teachers = Teacher::where('status', 'active')->orderBy('name')->get();
        $workingDays = WorkingDay::where('is_active', true)->orderBy('day_of_week')->get();

        return view('academics.teacher_schedules.create', compact('teachers', 'workingDays'));
    }

    /**
     * Store a newly created teacher schedule in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'teacher_id' => ['required', 'exists:teachers,id'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'type' => ['required', Rule::in([TeacherSchedule::TYPE_TEACHING, TeacherSchedule::TYPE_DUTY])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'teacher_id.required' => 'Pilih guru yang bertugas.',
            'day_of_week.required' => 'Pilih hari tugas.',
            'type.required' => 'Pilih jenis tugas guru.',
        ]);

        $teacher = Teacher::findOrFail($validated['teacher_id']);
        if ($teacher->status !== 'active') {
            return back()->withInput()->with('error', 'Guru yang dipilih berstatus nonaktif.');
        }

        // Rule 1: Satu Guru Satu Tugas Per Hari (No duplicate active task on same day)
        $existingTask = TeacherSchedule::where('teacher_id', $validated['teacher_id'])
            ->where('day_of_week', $validated['day_of_week'])
            ->where('status', 'active')
            ->first();

        if ($existingTask && $validated['status'] === 'active') {
            return back()->withInput()->with('error', 'Guru sudah memiliki tugas pada hari ini.');
        }

        $schedule = TeacherSchedule::create($validated);

        AuditLog::record(
            action: 'Tambah Jadwal Tugas Guru',
            description: "Menambahkan jadwal tugas {$schedule->type_label} untuk {$teacher->name} pada hari {$schedule->day_name}.",
            targetType: 'TeacherSchedule',
            targetId: $schedule->id
        );

        return redirect()->route('teacher-schedules.index')
            ->with('success', "Jadwal tugas {$teacher->name} berhasil ditambahkan.");
    }

    /**
     * Display the specified schedule detail (Phase 23).
     */
    public function show(TeacherSchedule $teacherSchedule)
    {
        $teacherSchedule->load('teacher');

        return view('academics.teacher_schedules.show', compact('teacherSchedule'));
    }

    /**
     * Show the form for editing the specified teacher schedule.
     */
    public function edit(TeacherSchedule $teacherSchedule)
    {
        $teachers = Teacher::orderBy('name')->get();
        $workingDays = WorkingDay::orderBy('day_of_week')->get();

        return view('academics.teacher_schedules.edit', compact('teacherSchedule', 'teachers', 'workingDays'));
    }

    /**
     * Update the specified teacher schedule in storage.
     */
    public function update(Request $request, TeacherSchedule $teacherSchedule)
    {
        $validated = $request->validate([
            'teacher_id' => ['required', 'exists:teachers,id'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'type' => ['required', Rule::in([TeacherSchedule::TYPE_TEACHING, TeacherSchedule::TYPE_DUTY])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'teacher_id.required' => 'Pilih guru yang bertugas.',
            'day_of_week.required' => 'Pilih hari tugas.',
            'type.required' => 'Pilih jenis tugas guru.',
        ]);

        $teacher = Teacher::findOrFail($validated['teacher_id']);

        // Rule 1: Satu Guru Satu Tugas Per Hari (Excluding current schedule)
        $existingTask = TeacherSchedule::where('teacher_id', $validated['teacher_id'])
            ->where('day_of_week', $validated['day_of_week'])
            ->where('status', 'active')
            ->where('id', '!=', $teacherSchedule->id)
            ->first();

        if ($existingTask && $validated['status'] === 'active') {
            return back()->withInput()->with('error', 'Guru sudah memiliki tugas pada hari ini.');
        }

        $teacherSchedule->update($validated);

        AuditLog::record(
            action: 'Perbarui Jadwal Tugas Guru',
            description: "Memperbarui jadwal tugas {$teacherSchedule->type_label} untuk {$teacher->name} pada hari {$teacherSchedule->day_name}.",
            targetType: 'TeacherSchedule',
            targetId: $teacherSchedule->id
        );

        return redirect()->route('teacher-schedules.index')
            ->with('success', "Jadwal tugas {$teacher->name} berhasil diperbarui.");
    }

    /**
     * Remove the specified teacher schedule from storage.
     */
    public function destroy(TeacherSchedule $teacherSchedule)
    {
        $teacherName = $teacherSchedule->teacher->name ?? 'Guru';
        $dayName = $teacherSchedule->day_name;
        $typeLabel = $teacherSchedule->type_label;
        $scheduleId = $teacherSchedule->id;

        $teacherSchedule->delete();

        AuditLog::record(
            action: 'Hapus Jadwal Tugas Guru',
            description: "Menghapus jadwal tugas {$typeLabel} ({$teacherName} - {$dayName}).",
            targetType: 'TeacherSchedule',
            targetId: $scheduleId
        );

        return redirect()->route('teacher-schedules.index')
            ->with('success', "Jadwal tugas {$typeLabel} ({$teacherName} - {$dayName}) berhasil dihapus.");
    }
}
