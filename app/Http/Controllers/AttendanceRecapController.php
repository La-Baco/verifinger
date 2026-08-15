<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Services\Attendance\AttendanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AttendanceRecapController extends Controller
{
    protected AttendanceService $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * Display monthly student attendance recap matrix (Phase 20).
     */
    public function students(Request $request)
    {
        $now = Carbon::now();
        $month = (int) $request->input('month', $now->month);
        $year = (int) $request->input('year', $now->year);
        $classId = $request->filled('class_id') ? (int) $request->input('class_id') : null;

        $classesList = SchoolClass::where('status', 'active')
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        $recap = $this->attendanceService->getStudentMonthlyRecap($month, $year, $classId, 3);

        return view('recap.students', compact(
            'recap',
            'classesList',
            'month',
            'year',
            'classId'
        ));
    }

    /**
     * Export Student Monthly Attendance Matrix to Official School PDF (Phase 21).
     */
    public function exportStudentsPdf(Request $request)
    {
        $now = Carbon::now();
        $month = (int) $request->input('month', $now->month);
        $year = (int) $request->input('year', $now->year);
        $classId = $request->filled('class_id') ? (int) $request->input('class_id') : null;

        // Load all classes (unpaginated) for PDF export
        $recap = $this->attendanceService->getStudentMonthlyRecap($month, $year, $classId, perPage: null);
        $logoBase64 = $this->getLogoBase64();

        $monthSlug = Str::slug($recap['month_name']);
        if ($classId && isset($recap['class_matrices'][$classId])) {
            $className = $recap['class_matrices'][$classId]['class']->name;
            $filename = 'rekap-presensi-siswa-' . Str::slug($className) . '-' . $monthSlug . '-' . $year . '.pdf';
        } else {
            $filename = 'rekap-presensi-siswa-' . $monthSlug . '-' . $year . '.pdf';
        }

        $pdf = Pdf::loadView('pdf.recap_students', compact('recap', 'logoBase64'))
            ->setPaper('a4', 'landscape')
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'defaultFont' => 'sans-serif',
            ]);

        return $pdf->stream($filename);
    }

    /**
     * Display monthly teacher attendance recap based on duties (Phase 20).
     */
    public function teachers(Request $request)
    {
        $now = Carbon::now();
        $month = (int) $request->input('month', $now->month);
        $year = (int) $request->input('year', $now->year);
        $teacherId = $request->filled('teacher_id') ? (int) $request->input('teacher_id') : null;

        $teachersList = Teacher::where('status', 'active')
            ->orderBy('name')
            ->get();

        $recap = $this->attendanceService->getTeacherMonthlyRecap($month, $year, $teacherId);

        return view('recap.teachers', compact(
            'recap',
            'teachersList',
            'month',
            'year',
            'teacherId'
        ));
    }

    /**
     * Export Teacher Monthly Duty Attendance to Official School PDF (Phase 21).
     */
    public function exportTeachersPdf(Request $request)
    {
        $now = Carbon::now();
        $month = (int) $request->input('month', $now->month);
        $year = (int) $request->input('year', $now->year);
        $teacherId = $request->filled('teacher_id') ? (int) $request->input('teacher_id') : null;

        $recap = $this->attendanceService->getTeacherMonthlyRecap($month, $year, $teacherId);
        $logoBase64 = $this->getLogoBase64();

        $monthSlug = Str::slug($recap['month_name']);
        if ($teacherId && !empty($recap['teacher_rows'])) {
            $teacherName = $recap['teacher_rows'][0]['teacher']->name;
            $filename = 'rekap-presensi-guru-' . Str::slug($teacherName) . '-' . $monthSlug . '-' . $year . '.pdf';
        } else {
            $filename = 'rekap-presensi-guru-' . $monthSlug . '-' . $year . '.pdf';
        }

        $pdf = Pdf::loadView('pdf.recap_teachers', compact('recap', 'logoBase64'))
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'defaultFont' => 'sans-serif',
            ]);

        return $pdf->stream($filename);
    }

    /**
     * Return JSON day-by-day duty log detail for a teacher (Phase 20 modal).
     */
    public function teacherDetail(Request $request, Teacher $teacher): JsonResponse
    {
        $now = Carbon::now();
        $month = (int) $request->input('month', $now->month);
        $year = (int) $request->input('year', $now->year);

        $detail = $this->attendanceService->getTeacherMonthlyDetail($teacher, $month, $year);

        return response()->json([
            'success' => true,
            'teacher_name' => $teacher->name,
            'teacher_nip' => $teacher->nip ?? 'Non-NIP',
            'month' => $month,
            'year' => $year,
            'logs' => $detail['logs'],
        ]);
    }

    /**
     * Update/correct attendance status from Recap via AJAX (Phase 20).
     */
    public function updateStatus(Request $request): JsonResponse
    {
        if (!auth()->user()->can('attendance.recap.update') && !auth()->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Administrator yang berwenang mengubah status presensi pada rekap.',
            ], 403);
        }

        $validated = $request->validate([
            'person_type' => ['required', 'string', 'in:student,teacher'],
            'person_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', 'string', 'in:present,late,sick,permission,absent'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $this->attendanceService->updateAttendanceStatus(
                $validated['person_type'],
                (int) $validated['person_id'],
                $validated['date'],
                $validated['status'],
                $validated['notes'] ?? null,
                (int) auth()->id()
            );

            return response()->json($result);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem saat memperbarui status presensi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper to encode school logo to Base64 data URI for safe PDF rendering.
     */
    protected function getLogoBase64(): string
    {
        $logoPath = public_path('assets/images/logo.png');
        if (file_exists($logoPath)) {
            $imageData = file_get_contents($logoPath);
            return 'data:image/png;base64,' . base64_encode($imageData);
        }

        return '';
    }
}
