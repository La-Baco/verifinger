<?php

namespace App\Http\Controllers;

use App\Models\Fingerprint;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\Fingerprint\FingerprintClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FingerprintController extends Controller
{
    protected FingerprintClient $client;

    public function __construct(FingerprintClient $client)
    {
        $this->client = $client;
    }

    /**
     * Display the Fingerprint Registration Hub for Admin (Phase 23).
     */
    public function registrationHub(Request $request)
    {
        $type = $request->input('type', 'student');
        $search = $request->input('search');
        $classId = $request->input('class_id');

        $classes = \App\Models\SchoolClass::where('status', 'active')->orderBy('grade')->orderBy('name')->get();

        if ($type === 'teacher') {
            $records = Teacher::query()
                ->withCount('fingerprints')
                ->when($search, function ($query, $search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('nip', 'like', "%{$search}%")
                          ->orWhere('name', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(10)
                ->withQueryString();
        } else {
            $type = 'student';
            $records = Student::query()
                ->with('schoolClass')
                ->withCount('fingerprints')
                ->when($classId, function ($query, $classId) {
                    $query->where('class_id', $classId);
                })
                ->when($search, function ($query, $search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('nis', 'like', "%{$search}%")
                          ->orWhere('name', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(10)
                ->withQueryString();
        }

        return view('fingerprint.registration', compact('records', 'type', 'classes', 'search', 'classId'));
    }

    /**
     * Display device testing page (Phase 11, 16, & Lazy ZK4500).
     */
    public function test()
    {
        return view('fingerprint.test');
    }

    /**
     * Get real-time status of the USB device (Cached for 2s to throttle high-frequency polling - Phase 27).
     */
    public function status(): JsonResponse
    {
        $status = \Illuminate\Support\Facades\Cache::remember('zk4500_status_cached', 2, function () {
            return $this->client->getDeviceStatus();
        });

        return response()->json($status);
    }

    /**
     * Complete 7-point Hardware & Biometric Diagnostic (Phase 41).
     */
    public function diagnostic(): JsonResponse
    {
        $diagnostic = $this->client->getHardwareDiagnostic();
        return response()->json($diagnostic);
    }

    /**
     * Reconnect to the USB device.
     */
    public function reconnect(): JsonResponse
    {
        \Illuminate\Support\Facades\Cache::forget('zk4500_status_cached');
        \Illuminate\Support\Facades\Cache::forget('zk4500_device_status_cache');

        $result = $this->client->reconnect();

        return response()->json($result);
    }

    /**
     * Capture single fingerprint for testing (5s timeout).
     */
    public function capture(): JsonResponse
    {
        $result = $this->client->capture(5);

        return response()->json([
            'success' => $result->success,
            'message' => $result->message,
            'has_template' => !empty($result->template),
        ]);
    }

    /**
     * Show registration/enrollment page for a student or teacher (Phase 12).
     */
    public function showEnroll(Request $request, string $type, int $id)
    {
        $person = $this->resolvePerson($type, $id);

        $existingFingers = $person->fingerprints->pluck('finger_name')->toArray();
        $selectedFinger = $request->query('finger', 'Jempol Kanan');

        $fingerIndexMap = [
            'Jempol Kanan' => 1,
            'Telunjuk Kanan' => 2,
            'Jari Tengah Kanan' => 3,
            'Jari Manis Kanan' => 4,
            'Kelingking Kanan' => 5,
            'Jempol Kiri' => 6,
            'Telunjuk Kiri' => 7,
            'Jari Tengah Kiri' => 8,
            'Jari Manis Kiri' => 9,
            'Kelingking Kiri' => 10,
        ];

        $defaultIndex = $fingerIndexMap[$selectedFinger] ?? 1;

        return view('fingerprint.enroll', compact('person', 'type', 'id', 'existingFingers', 'selectedFinger', 'defaultIndex'));
    }

    /**
     * Handle enrollment submission.
     */
    public function enroll(Request $request, string $type, int $id)
    {
        $request->validate([
            'finger_name' => ['required', 'string', 'max:50'],
            'finger_index' => ['nullable', 'integer', 'min:0', 'max:10'],
        ]);

        $fingerIndexMap = [
            'Jempol Kanan' => 1,
            'Telunjuk Kanan' => 2,
            'Jari Tengah Kanan' => 3,
            'Jari Manis Kanan' => 4,
            'Kelingking Kanan' => 5,
            'Jempol Kiri' => 6,
            'Telunjuk Kiri' => 7,
            'Jari Tengah Kiri' => 8,
            'Jari Manis Kiri' => 9,
            'Kelingking Kiri' => 10,
        ];

        $fingerName = trim($request->input('finger_name'));
        $fingerIndex = (int) ($request->input('finger_index') ?: ($fingerIndexMap[$fingerName] ?? 1));

        $person = $this->resolvePerson($type, $id);

        // Perform 3-press enrollment via Biometric Service
        $result = $this->client->enroll(30);

        if (!$result->success || empty($result->template)) {
            return back()->withInput()->with('error', $result->message ?? 'Gagal mendaftarkan sidik jari.');
        }

        // Save or update fingerprint in database
        $fp = Fingerprint::updateOrCreate(
            [
                'person_type' => get_class($person),
                'person_id' => $person->id,
                'finger_name' => $fingerName,
            ],
            [
                'finger_index' => $fingerIndex,
                'template' => $result->template,
            ]
        );

        \App\Models\AuditLog::record(
            action: 'Registrasi Sidik Jari',
            description: "Mendaftarkan sidik jari ({$fingerName}) untuk {$person->name}.",
            targetType: 'Fingerprint',
            targetId: $fp->id
        );

        $redirectRoute = ($type === 'student') ? 'students.show' : 'teachers.show';

        return redirect()->route($redirectRoute, $person)
            ->with('success', "Sidik jari ({$fingerName}) berhasil didaftarkan.");
    }

    /**
     * Delete a registered fingerprint.
     */
    public function destroy(Fingerprint $fingerprint)
    {
        $person = $fingerprint->fingerable;
        $fingerName = $fingerprint->finger_name;
        $personName = $person->name ?? 'Pengguna';
        $fpId = $fingerprint->id;

        $fingerprint->delete();

        \App\Models\AuditLog::record(
            action: 'Hapus Sidik Jari',
            description: "Menghapus sidik jari ({$fingerName}) milik {$personName}.",
            targetType: 'Fingerprint',
            targetId: $fpId
        );

        $type = ($person instanceof Student) ? 'students.show' : 'teachers.show';

        return redirect()->route($type, $person)
            ->with('success', "Sidik jari ({$fingerName}) berhasil dihapus.");
    }

    /**
     * Show 1:N fingerprint identification test page (Phase 13, 16, & Lazy ZK4500).
     */
    public function showIdentify()
    {
        $totalRegistered = Fingerprint::count();

        return view('fingerprint.identify', compact('totalRegistered'));
    }

    /**
     * Perform 1:N biometric identification against all registered templates (Strictly test only, no attendance recorded).
     */
    public function identify(): JsonResponse
    {
        // Load all active fingerprint templates from SQLite
        $fingerprints = Fingerprint::with('fingerable')->get();

        if ($fingerprints->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada sidik jari yang terdaftar di database.',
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

        $result = $this->client->identify($templateList, 5);

        if (!$result->success) {
            return response()->json([
                'success' => false,
                'message' => $result->message,
            ]);
        }

        // Resolve matched person details
        $matchedPerson = null;
        $personName = 'Tidak Diketahui';
        $personIdentifier = '-';
        $role = 'Tidak Diketahui';
        $className = '-';

        if ($result->matchedType === Student::class) {
            $student = Student::with('schoolClass')->find($result->matchedId);
            if ($student) {
                $matchedPerson = $student;
                $personName = $student->name;
                $personIdentifier = 'NIS: ' . $student->nis;
                $role = 'Siswa';
                $className = $student->schoolClass ? $student->schoolClass->full_name : 'Belum Ada Kelas';
            }
        } elseif ($result->matchedType === Teacher::class) {
            $teacher = Teacher::find($result->matchedId);
            if ($teacher) {
                $matchedPerson = $teacher;
                $personName = $teacher->name;
                $personIdentifier = 'NIP: ' . ($teacher->nip ?? 'Non-NIP');
                $role = 'Guru / Pegawai';
                $className = '-';
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Identifikasi sidik jari berhasil dicocokkan!',
            'person_name' => $personName,
            'identifier' => $personIdentifier,
            'role' => $role,
            'class_name' => $className,
            'finger_name' => $result->raw['finger_name'] ?? 'Sidik Jari Terdaftar',
            'score' => $result->score,
        ]);
    }

    /**
     * Resolve person model instance.
     */
    protected function resolvePerson(string $type, int $id): Student|Teacher
    {
        if ($type === 'student') {
            return Student::findOrFail($id);
        } elseif ($type === 'teacher') {
            return Teacher::findOrFail($id);
        }

        abort(404, 'Tipe person tidak valid.');
    }
}
