<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Fingerprint;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\Attendance\AttendanceService;
use App\Services\Fingerprint\FingerprintClient;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    protected FingerprintClient $fingerprintClient;
    protected AttendanceService $attendanceService;

    public function __construct(
        FingerprintClient $fingerprintClient,
        AttendanceService $attendanceService
    ) {
        $this->fingerprintClient = $fingerprintClient;
        $this->attendanceService = $attendanceService;
    }

    /**
     * Display the dedicated attendance kiosk machine page (Phase 14, 16, & 22).
     */
    public function machine()
    {
        $deviceStatus = $this->fingerprintClient->getDeviceStatus();
        $periodInfo = $this->attendanceService->getCurrentPeriod();
        $totalRegistered = Fingerprint::count();

        $today = Carbon::today()->toDateString();
        $recentAttendances = Attendance::with([
            'attendable' => function ($morphTo) {
                $morphTo->morphWith([
                    Student::class => ['schoolClass'],
                ]);
            },
        ])
        ->whereDate('attendance_date', $today)
        ->latest('updated_at')
        ->take(10)
        ->get();

        return view('fingerprint.attendance', compact('deviceStatus', 'periodInfo', 'totalRegistered', 'recentAttendances'));
    }

    /**
     * Process live fingerprint scan on the attendance machine.
     */
    public function processScan(): JsonResponse
    {
        // 1. Load all registered fingerprint templates
        $fingerprints = Fingerprint::with('fingerable')->get();

        if ($fingerprints->isEmpty()) {
            return response()->json([
                'success' => false,
                'action' => 'fingerprint_not_found',
                'message' => 'Belum ada sidik jari yang terdaftar di sistem.',
            ]);
        }

        $templateList = [];
        foreach ($fingerprints as $fp) {
            $templateList[] = [
                'person_id' => $fp->person_id,
                'person_type' => $fp->person_type,
                'finger_name' => $fp->finger_name,
                'template' => $fp->template,
            ];
        }

        // 2. Perform 1:N Biometric Identification
        $identifyResult = $this->fingerprintClient->identify($templateList, 15);

        if (!$identifyResult->success || empty($identifyResult->matchedId)) {
            return response()->json([
                'success' => false,
                'action' => 'fingerprint_not_found',
                'message' => $identifyResult->message ?? 'Sidik jari tidak dikenali di database sekolah.',
            ]);
        }

        // 3. Process Attendance Logic via AttendanceService
        $fingerName = $identifyResult->raw['finger_name'] ?? 'Sidik Jari';
        $attendanceResult = $this->attendanceService->processFingerprintAttendance(
            personType: $identifyResult->matchedType,
            personId: $identifyResult->matchedId,
            score: $identifyResult->score,
            fingerName: $fingerName,
            device: 'ZK4500 USB'
        );

        $person = $attendanceResult->person;
        $identifier = '-';
        $className = null;

        if ($person instanceof Student) {
            $identifier = 'NIS: ' . $person->nis;
            $className = $person->schoolClass?->full_name ?? $person->schoolClass?->name ?? '-';
        } elseif ($person instanceof Teacher) {
            $identifier = 'NIP: ' . ($person->nip ?? 'Non-NIP');
            $className = 'Guru Pengajar / Piket';
        }

        $statusLabels = [
            'present' => 'HADIR',
            'late' => 'TERLAMBAT',
            'sick' => 'SAKIT',
            'permission' => 'IZIN',
            'absent' => 'ALFA',
        ];
        $statusLabel = $statusLabels[$attendanceResult->status] ?? strtoupper($attendanceResult->status ?? '-');
        if ($attendanceResult->action === 'checked_out') {
            $statusLabel = 'PULANG';
        }

        return response()->json([
            'success' => $attendanceResult->success,
            'action' => $attendanceResult->action,
            'message' => $attendanceResult->message,
            'person_name' => $person?->name ?? 'Tidak Diketahui',
            'class_name' => $className,
            'identifier' => $identifier,
            'role' => $attendanceResult->role ?? 'Pengguna',
            'status' => $attendanceResult->status,
            'status_label' => $statusLabel,
            'check_in_status' => $attendanceResult->checkInStatus,
            'time' => $attendanceResult->time ?? Carbon::now()->format('H:i:s'),
            'score' => $attendanceResult->score,
            'finger_name' => $attendanceResult->fingerName,
            'existing_check_in' => $attendanceResult->attendance?->check_in,
        ]);
    }

    /**
     * Get real-time active attendance period.
     */
    public function currentPeriod(): JsonResponse
    {
        $periodInfo = $this->attendanceService->getCurrentPeriod();

        return response()->json($periodInfo);
    }

    /**
     * Display the attendance logs and history page with role, class, status, and source filters.
     */
    public function index(Request $request)
    {
        $date = $request->input('date', Carbon::today()->toDateString());
        $search = $request->input('search');
        $type = $request->input('type'); // 'student' or 'teacher' or null
        $classId = $request->input('class_id');
        $status = $request->input('status'); // 'present', 'late', 'sick', 'permission', 'absent'

        $classes = SchoolClass::where('status', 'active')->orderBy('grade')->orderBy('name')->get();

        $query = Attendance::with([
            'attendable' => function ($morphTo) {
                $morphTo->morphWith([
                    Student::class => ['schoolClass'],
                ]);
            },
            'updatedByUser',
        ])->whereDate('attendance_date', $date);

        if ($type === 'student') {
            $query->where('attendable_type', Student::class);
        } elseif ($type === 'teacher') {
            $query->where('attendable_type', Teacher::class);
        }

        if ($classId) {
            $query->where('attendable_type', Student::class)
                ->whereHasMorph('attendable', [Student::class], function ($q) use ($classId) {
                    $q->where('class_id', $classId);
                });
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->whereHasMorph('attendable', [Student::class, Teacher::class], function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        $attendances = $query->latest('updated_at')->paginate(15)->withQueryString();

        // Statistics for selected date
        $totalToday = Attendance::whereDate('attendance_date', $date)->count();
        $presentCount = Attendance::whereDate('attendance_date', $date)->where('status', 'present')->count();
        $lateCount = Attendance::whereDate('attendance_date', $date)->where('status', 'late')->count();
        $sickCount = Attendance::whereDate('attendance_date', $date)->where('status', 'sick')->count();
        $permissionCount = Attendance::whereDate('attendance_date', $date)->where('status', 'permission')->count();
        $absentCount = Attendance::whereDate('attendance_date', $date)->where('status', 'absent')->count();

        return view('attendance.index', compact(
            'attendances',
            'classes',
            'date',
            'search',
            'type',
            'classId',
            'status',
            'totalToday',
            'presentCount',
            'lateCount',
            'sickCount',
            'permissionCount',
            'absentCount'
        ));
    }
}
