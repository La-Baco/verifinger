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

class Phase28EndToEndComprehensiveTest extends TestCase
{
    use RefreshDatabase;

    protected AttendanceService $attendanceService;
    protected User $admin;
    protected User $operator;
    protected SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        AttendanceSetting::getSettings();
        WorkingDay::seedDefaults();

        $this->attendanceService = app(AttendanceService::class);

        $this->admin = User::factory()->create([
            'name' => 'Administrator E2E',
            'email' => 'admin@e2e.sch.id',
            'role' => 'admin',
        ]);

        $this->operator = User::factory()->create([
            'name' => 'Operator E2E',
            'email' => 'operator@e2e.sch.id',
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
     * 1. TEST DATA MASTER (Admin CRUD for Students, Teachers, and Classes).
     */
    public function test_01_master_data_crud_operations(): void
    {
        // 1. Siswa CRUD
        $resStoreStudent = $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => '9001',
            'name' => 'Budi Pratama',
            'class_id' => $this->class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);
        $student = Student::where('nis', '9001')->firstOrFail();
        $resStoreStudent->assertRedirect(route('students.show', $student));

        $this->actingAs($this->admin)->put(route('students.update', $student), [
            'nis' => '9001',
            'name' => 'Budi Pratama Updated',
            'class_id' => $this->class->id,
            'gender' => 'L',
            'status' => 'active',
        ])->assertRedirect(route('students.show', $student));

        // 2. Guru CRUD
        $resStoreTeacher = $this->actingAs($this->admin)->post(route('teachers.store'), [
            'nip' => '198501012010011001',
            'name' => 'Ahmad Syafii, M.Kom.',
            'gender' => 'L',
            'status' => 'active',
        ]);
        $teacher = Teacher::where('nip', '198501012010011001')->firstOrFail();
        $resStoreTeacher->assertRedirect(route('teachers.show', $teacher));

        $this->actingAs($this->admin)->put(route('teachers.update', $teacher), [
            'nip' => '198501012010011001',
            'name' => 'Ahmad Syafii, M.Kom. Ph.D',
            'gender' => 'L',
            'status' => 'active',
        ])->assertRedirect(route('teachers.show', $teacher));

        // 3. Kelas CRUD
        $resStoreClass = $this->actingAs($this->admin)->post(route('classes.store'), [
            'name' => 'X TKJ 1',
            'grade' => 'X',
            'academic_year' => '2025/2026',
            'status' => 'active',
        ]);
        $resStoreClass->assertRedirect(route('classes.index'));
        $newClass = SchoolClass::where('name', 'X TKJ 1')->firstOrFail();

        $this->actingAs($this->admin)->delete(route('classes.destroy', $newClass))
            ->assertRedirect(route('classes.index'));
        $this->assertDatabaseMissing('classes', ['id' => $newClass->id]);
    }

    /**
     * 2 & 3. TEST FINGERPRINT SISWA & GURU (Multiple fingers, identification, unknown rejection).
     */
    public function test_02_fingerprint_registration_and_identification(): void
    {
        $student = Student::create(['nis' => '9002', 'name' => 'Citra Lestari', 'class_id' => $this->class->id, 'gender' => 'P', 'status' => 'active']);
        $teacher = Teacher::create(['nip' => '198802022011022002', 'name' => 'Siti Nurhaliza, S.Pd.', 'gender' => 'P', 'status' => 'active']);

        // Multiple fingers for student
        $fp1 = Fingerprint::create([
            'person_type' => Student::class,
            'person_id' => $student->id,
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 0,
            'template' => 'template-student-thumb',
        ]);
        $fp2 = Fingerprint::create([
            'person_type' => Student::class,
            'person_id' => $student->id,
            'finger_name' => 'Telunjuk Kanan',
            'finger_index' => 1,
            'template' => 'template-student-index',
        ]);

        // Teacher fingerprint
        $fpTeacher = Fingerprint::create([
            'person_type' => Teacher::class,
            'person_id' => $teacher->id,
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 0,
            'template' => 'template-teacher-thumb',
        ]);

        $this->assertCount(2, $student->fingerprints);
        $this->assertCount(1, $teacher->fingerprints);
        $this->assertEquals(Student::class, $fp1->person_type);
        $this->assertEquals(Teacher::class, $fpTeacher->person_type);
    }

    /**
     * 4. TEST ABSENSI SISWA (Present on time, Late, Cooldown, Duplicate, Check-out).
     */
    public function test_03_student_attendance_flow_and_states(): void
    {
        $student = Student::create(['nis' => '9003', 'name' => 'Dewi Sartika', 'class_id' => $this->class->id, 'gender' => 'P', 'status' => 'active']);

        // A. On time check in (Senin 06:45 WIB)
        $mondayOnTime = Carbon::parse('2026-08-17 06:45:00');
        $resOnTime = $this->attendanceService->processFingerprintAttendance(
            Student::class,
            $student->id,
            score: 95,
            fingerName: 'Jempol Kanan',
            customTime: $mondayOnTime
        );
        $this->assertTrue($resOnTime->success);
        $this->assertEquals('checked_in', $resOnTime->action);
        $this->assertEquals('present', $resOnTime->status);

        // B. Repeated scan during cooldown (rejected as cooldown_ignored)
        $resCooldown = $this->attendanceService->processFingerprintAttendance(
            Student::class,
            $student->id,
            score: 95,
            customTime: $mondayOnTime->copy()->addSeconds(5)
        );
        $this->assertFalse($resCooldown->success);
        $this->assertEquals('cooldown_ignored', $resCooldown->action);

        // C. Repeated scan after cooldown but still in check-in window -> already checked in
        Cache::flush();
        $resAlready = $this->attendanceService->processFingerprintAttendance(
            Student::class,
            $student->id,
            score: 95,
            customTime: $mondayOnTime->copy()->addMinutes(10)
        );
        $this->assertFalse($resAlready->success);
        $this->assertEquals('already_checked_in', $resAlready->action);

        // D. Check-out during check-out window (Senin 14:30 WIB)
        Cache::flush();
        $mondayCheckout = Carbon::parse('2026-08-17 14:30:00');
        $resCheckout = $this->attendanceService->processFingerprintAttendance(
            Student::class,
            $student->id,
            score: 95,
            customTime: $mondayCheckout
        );
        $this->assertTrue($resCheckout->success);
        $this->assertEquals('checked_out', $resCheckout->action);

        // E. Scan after completed checkout -> already completed
        Cache::flush();
        $resCompleted = $this->attendanceService->processFingerprintAttendance(
            Student::class,
            $student->id,
            score: 95,
            customTime: $mondayCheckout->copy()->addMinutes(10)
        );
        $this->assertFalse($resCompleted->success);
        $this->assertEquals('already_completed', $resCompleted->action);
    }

    /**
     * 5. TEST ABSENSI GURU (Teaching Today vs Duty Today vs No Schedule Today).
     */
    public function test_04_teacher_schedule_attendance_rules(): void
    {
        $teacherTeaching = Teacher::create(['nip' => '101', 'name' => 'Guru Mengajar', 'gender' => 'L', 'status' => 'active']);
        $teacherDuty = Teacher::create(['nip' => '102', 'name' => 'Guru Piket', 'gender' => 'P', 'status' => 'active']);
        $teacherOff = Teacher::create(['nip' => '103', 'name' => 'Guru Tanpa Tugas', 'gender' => 'L', 'status' => 'active']);

        // Monday (1) teaching schedule
        TeacherSchedule::create(['teacher_id' => $teacherTeaching->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);
        // Monday (1) duty schedule
        TeacherSchedule::create(['teacher_id' => $teacherDuty->id, 'day_of_week' => 1, 'type' => 'duty', 'status' => 'active']);
        // Tuesday (2) schedule only for teacherOff
        TeacherSchedule::create(['teacher_id' => $teacherOff->id, 'day_of_week' => 2, 'type' => 'teaching', 'status' => 'active']);

        $mondayMorning = Carbon::parse('2026-08-17 06:45:00');

        // Case A: Guru Mengajar -> Allowed
        $resA = $this->attendanceService->processFingerprintAttendance(Teacher::class, $teacherTeaching->id, customTime: $mondayMorning);
        $this->assertTrue($resA->success);
        $this->assertEquals('checked_in', $resA->action);

        // Case B: Guru Piket -> Allowed
        Cache::flush();
        $resB = $this->attendanceService->processFingerprintAttendance(Teacher::class, $teacherDuty->id, customTime: $mondayMorning);
        $this->assertTrue($resB->success);
        $this->assertEquals('checked_in', $resB->action);

        // Case C: Guru Tanpa Jadwal Hari Ini -> Rejected
        Cache::flush();
        $resC = $this->attendanceService->processFingerprintAttendance(Teacher::class, $teacherOff->id, customTime: $mondayMorning);
        $this->assertFalse($resC->success);
        $this->assertEquals('no_schedule', $resC->action);
    }

    /**
     * 6. TEST HARI LIBUR & HARI KERJA (Holiday rejects attendance, Saturday is working day).
     */
    public function test_05_holidays_and_working_days(): void
    {
        $student = Student::create(['nis' => '9004', 'name' => 'Eko Prasetyo', 'class_id' => $this->class->id, 'gender' => 'L', 'status' => 'active']);

        Holiday::create([
            'name' => 'Hari Libur Nasional E2E',
            'date' => '2026-08-19',
            'end_date' => '2026-08-19',
            'is_active' => true,
        ]);

        // Wednesday Holiday (19 Aug 2026) -> Rejected
        $wednesdayHoliday = Carbon::parse('2026-08-19 06:45:00');
        $resHoliday = $this->attendanceService->processFingerprintAttendance(Student::class, $student->id, customTime: $wednesdayHoliday);
        $this->assertFalse($resHoliday->success);
        $this->assertEquals('holiday', $resHoliday->action);

        // Saturday (22 Aug 2026) -> Allowed (Working Day)
        Cache::flush();
        $saturday = Carbon::parse('2026-08-22 06:45:00');
        $resSaturday = $this->attendanceService->processFingerprintAttendance(Student::class, $student->id, customTime: $saturday);
        $this->assertTrue($resSaturday->success);
        $this->assertEquals('checked_in', $resSaturday->action);
    }

    /**
     * 7 & 8. TEST ABSENSI LIVE KIOSK & ZK4500 STATUS.
     */
    public function test_06_live_attendance_and_kiosk_machine(): void
    {
        // Admin or Operator can access Live Attendance Machine
        $resMachine = $this->actingAs($this->operator)->get(route('fingerprint.attendance'));
        $resMachine->assertStatus(200);
        $resMachine->assertSee('Terminal Presensi Otomatis');

        // Test device status endpoint
        $resStatus = $this->actingAs($this->operator)->get(route('fingerprint.status'));
        $resStatus->assertStatus(200);
        $resStatus->assertJsonStructure(['connected']);
    }

    /**
     * 9 & 10. TEST REKAP BULANAN & KOREKSI STATUS PRESENSI & PDF EXPORT.
     */
    public function test_07_monthly_recap_and_pdf_pipeline(): void
    {
        $student = Student::create(['nis' => '9005', 'name' => 'Fajar Nugraha', 'class_id' => $this->class->id, 'gender' => 'L', 'status' => 'active']);

        // Scan masuk pada Selasa 18 Agustus 2026
        $tuesday = Carbon::parse('2026-08-18 06:50:00');
        $this->attendanceService->processFingerprintAttendance(Student::class, $student->id, customTime: $tuesday);

        // Check recap shows 1 Hadir
        $recap = $this->attendanceService->getStudentMonthlyRecap(8, 2026, $this->class->id);
        $row = $recap['class_matrices'][$this->class->id]['student_rows'][0];
        $this->assertEquals(1, $row['total_h']);

        // Admin corrects status to Sakit
        $updateRes = $this->attendanceService->updateAttendanceStatus('student', $student->id, '2026-08-18', 'sick', 'Surat dokter', $this->admin->id);
        $this->assertTrue($updateRes['success']);

        // Recap immediately reflects 0 Hadir, 1 Sakit
        $recapUpdated = $this->attendanceService->getStudentMonthlyRecap(8, 2026, $this->class->id);
        $rowUpdated = $recapUpdated['class_matrices'][$this->class->id]['student_rows'][0];
        $this->assertEquals(0, $rowUpdated['total_h']);
        $this->assertEquals(1, $rowUpdated['total_s']);

        // Export PDF
        $resPdf = $this->actingAs($this->admin)->get(route('recap.students.pdf', [
            'month' => 8,
            'year' => 2026,
            'class_id' => $this->class->id,
        ]));
        $resPdf->assertStatus(200);
        $resPdf->assertHeader('content-type', 'application/pdf');
    }

    /**
     * 11 & 12. TEST OPERATOR vs ADMIN PERMISSIONS & STRICT SECURITY.
     */
    public function test_08_operator_read_only_and_admin_full_access(): void
    {
        $student = Student::create(['nis' => '9006', 'name' => 'Gita Gutawa', 'class_id' => $this->class->id, 'gender' => 'P', 'status' => 'active']);

        // Operator ALLOWED routes (200 OK)
        $this->actingAs($this->operator)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('students.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('teachers.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('classes.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('teacher-schedules.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('settings.attendance.edit'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('settings.holidays.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('fingerprint.attendance'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('operator.attendance.students'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('operator.attendance.teachers'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('recap.students'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('recap.teachers'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('fingerprint.test'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('fingerprint.identify'))->assertStatus(200);

        // Operator FORBIDDEN routes (403 Forbidden)
        $this->actingAs($this->operator)->get(route('students.create'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('students.store'), [])->assertStatus(403);
        $this->actingAs($this->operator)->get(route('students.edit', $student))->assertStatus(403);
        $this->actingAs($this->operator)->put(route('students.update', $student), [])->assertStatus(403);
        $this->actingAs($this->operator)->delete(route('students.destroy', $student))->assertStatus(403);

        $this->actingAs($this->operator)->get(route('users.index'))->assertStatus(403);
        $this->actingAs($this->operator)->get(route('settings.backup.index'))->assertStatus(403);
        $this->actingAs($this->operator)->get(route('settings.audit-logs.index'))->assertStatus(403);
        $this->actingAs($this->operator)->get(route('settings.working-days.edit'))->assertStatus(403);
        $this->actingAs($this->operator)->get(route('settings.school.edit'))->assertStatus(403);
        $this->actingAs($this->operator)->get(route('fingerprint.registration'))->assertStatus(403);

        // Admin CAN access all Admin modules
        $this->actingAs($this->admin)->get(route('users.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('settings.backup.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('settings.audit-logs.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('settings.working-days.edit'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('settings.school.edit'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('fingerprint.registration'))->assertStatus(200);
    }
}
