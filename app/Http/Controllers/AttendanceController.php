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
     * Display the dedicated attendance kiosk machine page (Phase 14, 16, 22, & Lazy ZK4500).
     */
    public function machine()
    {
        $periodInfo = $this->attendanceService->getCurrentPeriod();
        $totalRegistered = Fingerprint::count();
        $deviceStatus = $this->fingerprintClient->getDeviceStatus();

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

        return view('fingerprint.attendance', compact('periodInfo', 'totalRegistered', 'recentAttendances', 'deviceStatus'));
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
                'status' => 'fingerprint_not_found',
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

        // 2. Perform 1:N Biometric Identification (5s timeout when online)
        $identifyResult = $this->fingerprintClient->identify($templateList, 5);

        if (!$identifyResult->success) {
            $msg = $identifyResult->message ?? '';
            $lowerMsg = strtolower($msg);
            $rawStatus = $identifyResult->raw['status'] ?? '';
            $rawAction = $identifyResult->raw['action'] ?? '';

            $isDisconnected = $rawStatus === 'offline' ||
                             $rawAction === 'device_disconnected' ||
                             str_contains($lowerMsg, 'tidak terhubung') ||
                             str_contains($lowerMsg, 'gagal dibuka') ||
                             str_contains($lowerMsg, 'tidak dapat terhubung') ||
                             str_contains($lowerMsg, 'offline') ||
                             str_contains($lowerMsg, 'connection') ||
                             str_contains($lowerMsg, 'gagal berkomunikasi') ||
                             str_contains($lowerMsg, 'refused') ||
                             str_contains($lowerMsg, 'curl') ||
                             str_contains($lowerMsg, 'no_device');

            $isTimeout = $rawStatus === 'no_fingerprint' ||
                         $rawAction === 'timeout' ||
                         str_contains($lowerMsg, 'timeout') ||
                         str_contains($lowerMsg, 'waktu habis') ||
                         str_contains($lowerMsg, 'tidak ada sidik jari');

            if ($isDisconnected) {
                return response()->json([
                    'success' => false,
                    'status' => 'offline',
                    'action' => 'device_disconnected',
                    'message' => $msg ?: 'Perangkat scanner ZK4500 tidak terdeteksi pada port USB.',
                ]);
            }

            if ($isTimeout) {
                return response()->json([
                    'success' => false,
                    'status' => 'no_fingerprint',
                    'action' => 'timeout',
                    'message' => $msg ?: 'Waktu tunggu habis (tidak ada sidik jari).',
                ]);
            }

            return response()->json([
                'success' => false,
                'status' => 'fingerprint_not_found',
                'action' => 'fingerprint_not_found',
                'message' => $msg ?: 'Sidik jari tidak cocok dengan data terdaftar.',
            ]);
        }

        if (empty($identifyResult->matchedId)) {
            return response()->json([
                'success' => false,
                'status' => 'fingerprint_not_found',
                'action' => 'fingerprint_not_found',
                'message' => $identifyResult->message ?? 'Sidik jari tidak cocok dengan data terdaftar.',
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
            'status' => $attendanceResult->success ? 'recognized' : ($attendanceResult->action ?? 'warning'),
            'action' => $attendanceResult->action,
            'message' => $attendanceResult->message,
            'person_name' => $person?->name ?? 'Tidak Diketahui',
            'class_name' => $className,
            'identifier' => $identifier,
            'role' => $attendanceResult->role ?? 'Pengguna',
            'attendance_status' => $attendanceResult->status,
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
     * Get real-time ZK4500 reader status for Live Attendance kiosk.
     */
    public function readerStatus(): JsonResponse
    {
        $status = \Illuminate\Support\Facades\Cache::remember('zk4500_status_cached', 2, function () {
            return $this->fingerprintClient->getDeviceStatus();
        });

        return response()->json($status);
    }

    /**
     * Start background persistent attendance listening session.
     */
    public function startSession(): JsonResponse
    {
        \Illuminate\Support\Facades\Cache::forget('zk4500_status_cached');
        \Illuminate\Support\Facades\Cache::forget('zk4500_device_status_cache');

        $fingerprints = Fingerprint::with('fingerable')->get();
        $templateList = [];

        foreach ($fingerprints as $fp) {
            if (!empty($fp->template)) {
                $templateList[] = [
                    'person_id' => $fp->person_id,
                    'person_type' => $fp->person_type,
                    'finger_name' => $fp->finger_name,
                    'template' => $fp->template,
                ];
            }
        }

        $result = $this->fingerprintClient->startAttendanceSession($templateList);

        return response()->json($result);
    }

    /**
     * Poll for newly captured fingerprint events from persistent session.
     */
    public function pollSession(): JsonResponse
    {
        $poll = $this->fingerprintClient->pollAttendanceSession();

        if (empty($poll['has_event'])) {
            return response()->json([
                'success' => true,
                'has_event' => false,
                'status' => $poll['status'] ?? 'waiting_for_finger',
                'message' => $poll['message'] ?? 'Menunggu sentuhan sidik jari...',
            ]);
        }

        $evt = $poll['event'] ?? [];
        $status = $evt['status'] ?? '';
        $matchedId = $evt['matched_id'] ?? null;
        $matchedType = $evt['matched_type'] ?? null;
        $score = $evt['score'] ?? null;
        $fingerName = $evt['finger_name'] ?? null;

        if ($status === 'recognized' && $matchedId !== null && $matchedId !== '' && $matchedType !== null && $matchedType !== '') {
            $fingerName = $fingerName ?: 'Sidik Jari';
            $attendanceResult = $this->attendanceService->processFingerprintAttendance(
                personType: $matchedType,
                personId: (int) $matchedId,
                score: (int) ($score ?? 0),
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
                'has_event' => true,
                'status' => $attendanceResult->success ? 'recognized' : ($attendanceResult->action ?? 'warning'),
                'action' => $attendanceResult->action,
                'message' => $attendanceResult->message,
                'person_name' => $person?->name ?? 'Tidak Diketahui',
                'class_name' => $className,
                'identifier' => $identifier,
                'role' => $attendanceResult->role ?? 'Pengguna',
                'attendance_status' => $attendanceResult->status,
                'status_label' => $statusLabel,
                'check_in_status' => $attendanceResult->checkInStatus,
                'time' => $attendanceResult->time ?? Carbon::now()->format('H:i:s'),
                'score' => $attendanceResult->score,
                'finger_name' => $attendanceResult->fingerName,
                'existing_check_in' => $attendanceResult->attendance?->check_in,
            ]);
        }

        return response()->json([
            'success' => false,
            'has_event' => true,
            'status' => 'fingerprint_not_found',
            'action' => 'fingerprint_not_found',
            'message' => $evt['message'] ?? 'Sidik jari tidak cocok dengan data terdaftar.',
        ]);
    }

    /**
     * Stop background persistent attendance listening session.
     */
    public function stopSession(): JsonResponse
    {
        $result = $this->fingerprintClient->stopAttendanceSession();

        return response()->json($result);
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

        // Optimized Statistics for selected date in 1 single database trip (Phase 27)
        $stats = Attendance::whereDate('attendance_date', $date)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $presentCount = (int) ($stats['present'] ?? 0);
        $lateCount = (int) ($stats['late'] ?? 0);
        $sickCount = (int) ($stats['sick'] ?? 0);
        $permissionCount = (int) ($stats['permission'] ?? 0);
        $absentCount = (int) ($stats['absent'] ?? 0);
        $totalToday = array_sum($stats);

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
