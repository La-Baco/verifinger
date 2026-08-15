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
     * Display device testing page (Phase 11 & 16).
     */
    public function test()
    {
        $deviceStatus = $this->client->getDeviceStatus();

        return view('fingerprint.test', compact('deviceStatus'));
    }

    /**
     * Get real-time status of the USB device.
     */
    public function status(): JsonResponse
    {
        $status = $this->client->getDeviceStatus();

        return response()->json($status);
    }

    /**
     * Reconnect to the USB device.
     */
    public function reconnect(): JsonResponse
    {
        $result = $this->client->reconnect();

        return response()->json($result);
    }

    /**
     * Capture single fingerprint for testing.
     */
    public function capture(): JsonResponse
    {
        $result = $this->client->capture(15);

        return response()->json([
            'success' => $result->success,
            'message' => $result->message,
            'has_template' => !empty($result->template),
        ]);
    }

    /**
     * Show registration/enrollment page for a student or teacher (Phase 12).
     */
    public function showEnroll(string $type, int $id)
    {
        $person = $this->resolvePerson($type, $id);
        $deviceStatus = $this->client->getDeviceStatus();

        $existingFingers = $person->fingerprints->pluck('finger_name')->toArray();

        return view('fingerprint.enroll', compact('person', 'type', 'id', 'deviceStatus', 'existingFingers'));
    }

    /**
     * Handle enrollment submission.
     */
    public function enroll(Request $request, string $type, int $id)
    {
        $request->validate([
            'finger_name' => ['required', 'string', 'max:50'],
            'finger_index' => ['required', 'integer', 'min:0', 'max:9'],
        ]);

        $person = $this->resolvePerson($type, $id);

        // Perform 3-press enrollment via Biometric Service
        $result = $this->client->enroll(30);

        if (!$result->success || empty($result->template)) {
            return back()->withInput()->with('error', $result->message ?? 'Gagal mendaftarkan sidik jari.');
        }

        // Save or update fingerprint in database
        Fingerprint::updateOrCreate(
            [
                'person_type' => get_class($person),
                'person_id' => $person->id,
                'finger_name' => $request->input('finger_name'),
            ],
            [
                'finger_index' => (int) $request->input('finger_index'),
                'template' => $result->template,
            ]
        );

        $redirectRoute = ($type === 'student') ? 'students.show' : 'teachers.show';

        return redirect()->route($redirectRoute, $person)
            ->with('success', "Sidik jari ({$request->input('finger_name')}) berhasil didaftarkan.");
    }

    /**
     * Delete a registered fingerprint.
     */
    public function destroy(Fingerprint $fingerprint)
    {
        $person = $fingerprint->fingerable;
        $fingerName = $fingerprint->finger_name;
        $fingerprint->delete();

        $type = ($person instanceof Student) ? 'students.show' : 'teachers.show';

        return redirect()->route($type, $person)
            ->with('success', "Sidik jari ({$fingerName}) berhasil dihapus.");
    }

    /**
     * Show 1:N fingerprint identification test page (Phase 13 & 16).
     */
    public function showIdentify()
    {
        $deviceStatus = $this->client->getDeviceStatus();
        $totalRegistered = Fingerprint::count();

        return view('fingerprint.identify', compact('deviceStatus', 'totalRegistered'));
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

        $result = $this->client->identify($templateList, 15);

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
