<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Fingerprint;
use App\Models\Holiday;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use App\Models\User;
use App\Models\WorkingDay;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class Phase24AttendanceFlowTest extends TestCase
{
    use RefreshDatabase;

    protected AttendanceService $service;
    protected User $admin;
    protected User $operator;
    protected SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        \App\Models\AttendanceSetting::getSettings();
        \App\Models\WorkingDay::seedDefaults();

        $this->service = app(AttendanceService::class);

        $this->admin = User::factory()->create([
            'name' => 'Admin Sekolah',
            'email' => 'admin@sekolah.sch.id',
            'role' => 'admin',
        ]);

        $this->operator = User::factory()->create([
            'name' => 'Operator Presensi',
            'email' => 'operator@sekolah.sch.id',
            'role' => 'operator',
        ]);

        $this->class = SchoolClass::create([
            'name' => 'XII RPL 1',
            'grade' => 'XII',
            'academic_year' => '2025/2026',
            'status' => 'active',
        ]);
    }

    /**
     * TEST 1: ABSENSI SISWA — Alur Sidik Jari Tepat Waktu, Terlambat, dan Cooldown.
     */
    public function test_student_fingerprint_attendance_flow(): void
    {
        $student = Student::create([
            'nis' => '1001',
            'name' => 'Fajar Pratama',
            'class_id' => $this->class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        Fingerprint::create([
            'person_type' => Student::class,
            'person_id' => $student->id,
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'base64_template_mock_1',
        ]);

        // 1. Scan masuk tepat waktu (Senin 06:45 WIB - Senin adalah Working Day)
        $mondayEarly = Carbon::parse('2026-08-17 06:45:00'); // Monday
        $resEarly = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            score: 90,
            fingerName: 'Jempol Kanan',
            customTime: $mondayEarly
        );

        $this->assertTrue($resEarly->success);
        $this->assertEquals('checked_in', $resEarly->action);
        $this->assertEquals('present', $resEarly->status);
        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'status' => 'present',
            'check_in' => '06:45:00',
        ]);

        // 2. Scan ganda saat cooldown (harus ditolak sebagai cooldown)
        $resDuplicate = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            score: 90,
            fingerName: 'Jempol Kanan',
            customTime: $mondayEarly->copy()->addSeconds(5)
        );
        $this->assertFalse($resDuplicate->success);
        $this->assertEquals('cooldown_ignored', $resDuplicate->action);

        // 3. Siswa kedua scan terlambat (Senin 07:20 WIB > 07:00 + 15 menit)
        Cache::flush();
        $student2 = Student::create([
            'nis' => '1002',
            'name' => 'Siti Nurhaliza',
            'class_id' => $this->class->id,
            'gender' => 'P',
            'status' => 'active',
        ]);

        $mondayLate = Carbon::parse('2026-08-17 07:20:00');
        $resLate = $this->service->processFingerprintAttendance(
            Student::class,
            $student2->id,
            score: 85,
            fingerName: 'Jempol Kanan',
            customTime: $mondayLate
        );

        $this->assertTrue($resLate->success);
        $this->assertEquals('checked_in', $resLate->action);
        $this->assertEquals('late', $resLate->status);
        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student2->id,
            'status' => 'late',
            'check_in' => '07:20:00',
        ]);

        // 4. Scan pulang (Senin 14:00 WIB)
        Cache::flush();
        $mondayOut = Carbon::parse('2026-08-17 14:00:00');
        $resOut = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            score: 88,
            fingerName: 'Jempol Kanan',
            customTime: $mondayOut
        );

        $this->assertTrue($resOut->success);
        $this->assertEquals('checked_out', $resOut->action);
        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'check_out' => '14:00:00',
        ]);
    }

    /**
     * TEST 2: ABSENSI GURU — Wajib Jadwal Mengajar ATAU Piket pada Hari Tersebut (Bukan Jam Mengajarnya).
     */
    public function test_teacher_attendance_schedule_rule(): void
    {
        $teacherTeaching = Teacher::create([
            'nip' => 'G101',
            'name' => 'Budi Santoso, M.Pd.',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $teacherDuty = Teacher::create([
            'nip' => 'G102',
            'name' => 'Dewi Lestari, S.Pd.',
            'gender' => 'P',
            'status' => 'active',
        ]);

        $teacherOff = Teacher::create([
            'nip' => 'G103',
            'name' => 'Hendra Gunawan, S.Kom.',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Senin (Day 1)
        TeacherSchedule::create([
            'teacher_id' => $teacherTeaching->id,
            'day_of_week' => 1,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        TeacherSchedule::create([
            'teacher_id' => $teacherDuty->id,
            'day_of_week' => 1,
            'type' => 'duty',
            'status' => 'active',
        ]);

        // Hendra hanya bertugas di hari Selasa (Day 2)
        TeacherSchedule::create([
            'teacher_id' => $teacherOff->id,
            'day_of_week' => 2,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        $mondayMorning = Carbon::parse('2026-08-17 06:50:00'); // Senin 06:50

        // 1. Guru Mengajar -> Berhasil Absen
        $resTeaching = $this->service->processFingerprintAttendance(
            Teacher::class,
            $teacherTeaching->id,
            score: 95,
            customTime: $mondayMorning
        );
        $this->assertTrue($resTeaching->success);
        $this->assertEquals('checked_in', $resTeaching->action);

        // 2. Guru Piket -> Berhasil Absen
        Cache::flush();
        $resDuty = $this->service->processFingerprintAttendance(
            Teacher::class,
            $teacherDuty->id,
            score: 92,
            customTime: $mondayMorning
        );
        $this->assertTrue($resDuty->success);
        $this->assertEquals('checked_in', $resDuty->action);

        // 3. Guru Tanpa Tugas Hari Ini -> Ditolak
        Cache::flush();
        $resOff = $this->service->processFingerprintAttendance(
            Teacher::class,
            $teacherOff->id,
            score: 90,
            customTime: $mondayMorning
        );
        $this->assertFalse($resOff->success);
        $this->assertEquals('no_schedule', $resOff->action);
    }

    /**
     * TEST 3: HARI LIBUR & HARI KERJA — Hari Libur memblokir absensi, Sabtu tetap hari sekolah.
     */
    public function test_holiday_and_working_days_behavior(): void
    {
        $student = Student::create([
            'nis' => '1005',
            'name' => 'Rian Hidayat',
            'class_id' => $this->class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Daftarkan Libur Nasional pada Senin 17 Agustus 2026
        Holiday::create([
            'name' => 'Hari Kemerdekaan RI Ke-81',
            'date' => '2026-08-17',
            'end_date' => '2026-08-17',
            'is_active' => true,
        ]);

        // 1. Hari Libur -> Ditolak dengan pesan nama hari libur
        $mondayHoliday = Carbon::parse('2026-08-17 06:50:00');
        $resHoliday = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: $mondayHoliday
        );
        $this->assertFalse($resHoliday->success);
        $this->assertEquals('holiday', $resHoliday->action);
        $this->assertStringContainsString('Hari Kemerdekaan RI', $resHoliday->message);

        // 2. Hari Sabtu (22 Agustus 2026) -> Tetap dianggap hari sekolah (Working Day)
        $saturday = Carbon::parse('2026-08-22 06:50:00');
        $resSaturday = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: $saturday
        );
        $this->assertTrue($resSaturday->success);
        $this->assertEquals('checked_in', $resSaturday->action);

        // 3. Hari Minggu (23 Agustus 2026) -> Ditolak karena non-working day
        Cache::flush();
        $sunday = Carbon::parse('2026-08-23 06:50:00');
        $resSunday = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: $sunday
        );
        $this->assertFalse($resSunday->success);
        $this->assertEquals('non_working_day', $resSunday->action);
    }

    /**
     * TEST 4: DATA PIPELINE KONSISTEN — Fingerprint -> Attendance -> Recap -> Update Status -> PDF Export.
     */
    public function test_end_to_end_attendance_to_recap_and_pdf_pipeline(): void
    {
        $student = Student::create([
            'nis' => '1006',
            'name' => 'Anisa Rahma',
            'class_id' => $this->class->id,
            'gender' => 'P',
            'status' => 'active',
        ]);

        // 1. Scan Masuk pada Selasa 18 Agustus 2026 (Bukan Libur)
        $tuesday = Carbon::parse('2026-08-18 06:55:00');
        $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: $tuesday
        );

        // 2. Ambil Rekap Siswa Bulan Agustus 2026
        $recap = $this->service->getStudentMonthlyRecap(8, 2026, $this->class->id);
        $this->assertArrayHasKey('class_matrices', $recap);
        $studentRow = $recap['class_matrices'][$this->class->id]['student_rows'][0];
        $this->assertEquals('Anisa Rahma', $studentRow['student']->name);
        $this->assertEquals(1, $studentRow['total_h']);

        // 3. Operator / Admin mengubah status tanggal 18 dari Hadir menjadi Izin
        $resUpdate = $this->service->updateAttendanceStatus(
            'student',
            $student->id,
            '2026-08-18',
            'permission',
            'Izin acara keluarga',
            $this->admin->id
        );
        $this->assertTrue($resUpdate['success']);

        // 4. Rekap terefleksi secara otomatis
        $recapUpdated = $this->service->getStudentMonthlyRecap(8, 2026, $this->class->id);
        $studentRowUpdated = $recapUpdated['class_matrices'][$this->class->id]['student_rows'][0];
        $this->assertEquals(0, $studentRowUpdated['total_h']);
        $this->assertEquals(1, $studentRowUpdated['total_i']);

        // 5. PDF Endpoint mengunduh rekap yang sama
        $responsePdf = $this->actingAs($this->admin)->get(route('recap.students.pdf', [
            'month' => 8,
            'year' => 2026,
            'class_id' => $this->class->id,
        ]));
        $responsePdf->assertStatus(200);
        $responsePdf->assertHeader('content-type', 'application/pdf');
    }

    /**
     * TEST 5: ROLE PERMISSIONS — Hak Akses Operator vs Admin pada Jam Absensi & Pengaturan.
     */
    public function test_role_permissions_for_attendance_settings(): void
    {
        // Admin can view and update attendance settings
        $this->actingAs($this->admin)->get(route('settings.attendance.edit'))->assertStatus(200);
        $this->actingAs($this->admin)->put(route('settings.attendance.update'), [
            'check_in_start' => '05:30',
            'official_check_in_time' => '07:00',
            'check_in_end' => '09:00',
            'late_tolerance' => 15,
            'check_out_start' => '13:00',
            'check_out_end' => '17:00',
            'cooldown_seconds' => 30,
        ])->assertRedirect(route('settings.attendance.edit'));

        // Operator can view attendance settings, but CANNOT update them (403 Forbidden)
        $this->actingAs($this->operator)->get(route('settings.attendance.edit'))->assertStatus(200);
        $this->actingAs($this->operator)->put(route('settings.attendance.update'), [
            'check_in_start' => '04:00',
        ])->assertStatus(403);
    }
}
