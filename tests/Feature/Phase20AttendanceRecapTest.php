<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceAuditLog;
use App\Models\AttendanceSetting;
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
use Tests\TestCase;

class Phase20AttendanceRecapTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected AttendanceService $service;

    protected function setUp(): void
    {
        parent::setUp();

        WorkingDay::seedDefaults();
        AttendanceSetting::getSettings();
        $this->service = app(AttendanceService::class);

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->operator = User::factory()->create([
            'role' => User::ROLE_OPERATOR,
        ]);
    }

    /**
     * TEST 1: Bulan Januari -> Tepat 31 Tanggal.
     */
    public function test_1_january_has_31_days(): void
    {
        $daysInfo = $this->service->getDaysInMonthInfo(1, 2026);
        $this->assertCount(31, $daysInfo);
        $this->assertEquals('2026-01-01', $daysInfo[1]['date']);
        $this->assertEquals('2026-01-31', $daysInfo[31]['date']);
    }

    /**
     * TEST 2: Bulan Februari Tahun Biasa (2026) -> Tepat 28 Tanggal.
     */
    public function test_2_february_regular_year_has_28_days(): void
    {
        $daysInfo = $this->service->getDaysInMonthInfo(2, 2026);
        $this->assertCount(28, $daysInfo);
        $this->assertEquals('2026-02-28', $daysInfo[28]['date']);
    }

    /**
     * TEST 3: Bulan Februari Tahun Kabisat (2024 / 2028) -> Tepat 29 Tanggal.
     */
    public function test_3_february_leap_year_has_29_days(): void
    {
        $daysInfo2024 = $this->service->getDaysInMonthInfo(2, 2024);
        $this->assertCount(29, $daysInfo2024);
        $this->assertEquals('2024-02-29', $daysInfo2024[29]['date']);

        $daysInfo2028 = $this->service->getDaysInMonthInfo(2, 2028);
        $this->assertCount(29, $daysInfo2028);
        $this->assertEquals('2028-02-29', $daysInfo2028[29]['date']);
    }

    /**
     * TEST 4: Bulan April -> Tepat 30 Tanggal.
     */
    public function test_4_april_has_30_days(): void
    {
        $daysInfo = $this->service->getDaysInMonthInfo(4, 2026);
        $this->assertCount(30, $daysInfo);
        $this->assertEquals('2026-04-30', $daysInfo[30]['date']);
    }

    /**
     * TEST 5: Hari Libur & Non-Working Day -> Ditampilkan '-' dan tidak dihitung Alfa.
     */
    public function test_5_holiday_and_non_working_day_shows_dash_and_not_alfa(): void
    {
        $class = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        $student = Student::create(['class_id' => $class->id, 'nis' => '1001', 'name' => 'Ahmad', 'gender' => 'L', 'status' => 'active']);

        Holiday::create([
            'name' => 'Hari Kemerdekaan RI',
            'date' => '2026-08-17', // Senin
            'is_active' => true,
        ]);

        $recap = $this->service->getStudentMonthlyRecap(8, 2026, $class->id);
        $studentRow = $recap['class_matrices'][$class->id]['student_rows'][0];

        // Tanggal 17 Agustus (Libur) -> Code '-'
        $this->assertEquals('-', $studentRow['days'][17]['code']);
        $this->assertEquals('off_day', $studentRow['days'][17]['status']);

        // Tanggal 23 Agustus (Minggu - default non-working day) -> Code '-'
        $this->assertEquals('-', $studentRow['days'][23]['code']);
        $this->assertEquals('off_day', $studentRow['days'][23]['status']);
    }

    /**
     * TEST 6-10: Status Hadir (H), Terlambat (T), Sakit (S), Izin (I), Alfa (A) dan Totals.
     */
    public function test_6_to_10_status_codes_and_totals(): void
    {
        $class = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        $student = Student::create(['class_id' => $class->id, 'nis' => '1001', 'name' => 'Budi Santoso', 'gender' => 'L', 'status' => 'active']);

        // 2026-08-03 (Senin) -> Hadir
        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-03',
            'check_in' => '06:45:00',
            'status' => 'present',
            'source' => 'fingerprint',
        ]);

        // 2026-08-04 (Selasa) -> Terlambat
        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-04',
            'check_in' => '07:30:00',
            'status' => 'late',
            'source' => 'fingerprint',
        ]);

        // 2026-08-05 (Rabu) -> Sakit
        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-05',
            'status' => 'sick',
            'source' => 'manual',
            'notes' => 'Demam',
        ]);

        // 2026-08-06 (Kamis) -> Izin
        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-06',
            'status' => 'permission',
            'source' => 'manual',
            'notes' => 'Acara keluarga',
        ]);

        // 2026-08-07 (Jumat) -> Alfa
        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-07',
            'status' => 'absent',
            'source' => 'system',
        ]);

        $recap = $this->service->getStudentMonthlyRecap(8, 2026, $class->id);
        $studentRow = $recap['class_matrices'][$class->id]['student_rows'][0];

        $this->assertEquals('H', $studentRow['days'][3]['code']);
        $this->assertEquals('T', $studentRow['days'][4]['code']);
        $this->assertEquals('S', $studentRow['days'][5]['code']);
        $this->assertEquals('I', $studentRow['days'][6]['code']);
        $this->assertEquals('A', $studentRow['days'][7]['code']);

        $this->assertGreaterThanOrEqual(1, $studentRow['total_h']);
        $this->assertGreaterThanOrEqual(1, $studentRow['total_t']);
        $this->assertGreaterThanOrEqual(1, $studentRow['total_s']);
        $this->assertGreaterThanOrEqual(1, $studentRow['total_i']);
        $this->assertGreaterThanOrEqual(1, $studentRow['total_a']);
    }

    /**
     * TEST 11: Semua Kelas -> Maksimal 3 tabel per halaman dengan pagination.
     */
    public function test_11_all_classes_paginated_to_max_3_per_page(): void
    {
        SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        SchoolClass::create(['name' => 'RPL 2', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        SchoolClass::create(['name' => 'TKJ 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        SchoolClass::create(['name' => 'TKJ 2', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        SchoolClass::create(['name' => 'MM 1', 'grade' => 'XI', 'academic_year' => '2026/2027', 'status' => 'active']);

        $recap = $this->service->getStudentMonthlyRecap(8, 2026, null, 3);

        $this->assertCount(3, $recap['classes']);
        $this->assertEquals(5, $recap['classes']->total());
        $this->assertEquals(2, $recap['classes']->lastPage());
    }

    /**
     * TEST 12: Pilih Satu Kelas -> Hanya satu tabel kelas.
     */
    public function test_12_single_class_filter_returns_only_one_class(): void
    {
        $class1 = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        SchoolClass::create(['name' => 'RPL 2', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);

        $recap = $this->service->getStudentMonthlyRecap(8, 2026, $class1->id);

        $this->assertCount(1, $recap['classes']);
        $this->assertArrayHasKey($class1->id, $recap['class_matrices']);
    }

    /**
     * TEST 13: Rekap Guru -> Perhitungan hanya berdasarkan jadwal tugas guru.
     */
    public function test_13_teacher_recap_only_counts_scheduled_duty_days(): void
    {
        $teacher = Teacher::create(['nip' => '3001', 'name' => 'Drs. Supardi', 'gender' => 'L', 'status' => 'active']);

        // Supardi hanya memiliki jadwal Mengajar pada hari Senin (1)
        TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => 1,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        // Pada bulan Agustus 2026, terdapat 5 hari Senin: 3, 10, 17 (Libur), 24, 31
        // Karena 17 Agustus adalah libur, total hari wajib hadir adalah 4 hari!
        Holiday::create([
            'name' => 'Hari Kemerdekaan RI',
            'date' => '2026-08-17',
            'is_active' => true,
        ]);

        // Supardi hadir pada 2026-08-03 dan 2026-08-10
        Attendance::create([
            'attendable_type' => Teacher::class,
            'attendable_id' => $teacher->id,
            'attendance_date' => '2026-08-03',
            'check_in' => '06:40:00',
            'status' => 'present',
            'source' => 'fingerprint',
        ]);
        Attendance::create([
            'attendable_type' => Teacher::class,
            'attendable_id' => $teacher->id,
            'attendance_date' => '2026-08-10',
            'check_in' => '06:45:00',
            'status' => 'present',
            'source' => 'fingerprint',
        ]);

        $teacherRecap = $this->service->getTeacherMonthlyRecap(8, 2026, $teacher->id);
        $teacherRow = $teacherRecap['teacher_rows'][0];

        $this->assertEquals(4, $teacherRow['total_duty_days']);
        $this->assertEquals(2, $teacherRow['total_h']);
        // Hari Selasa s/d Sabtu TIDAK dihitung sebagai Alfa!
    }

    /**
     * TEST 14: Guru Detail Endpoint -> Mengembalikan log detail harian guru.
     */
    public function test_14_teacher_detail_endpoint_returns_json_logs(): void
    {
        $teacher = Teacher::create(['nip' => '3002', 'name' => 'Endang, M.Pd.', 'gender' => 'P', 'status' => 'active']);
        TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => 1,
            'type' => 'duty',
            'status' => 'active',
        ]);

        Attendance::create([
            'attendable_type' => Teacher::class,
            'attendable_id' => $teacher->id,
            'attendance_date' => '2026-08-03',
            'check_in' => '06:35:00',
            'check_out' => '14:15:00',
            'status' => 'present',
            'source' => 'fingerprint',
        ]);

        $response = $this->actingAs($this->operator)
            ->getJson(route('recap.teachers.detail', ['teacher' => $teacher->id, 'month' => 8, 'year' => 2026]));

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('teacher_name', 'Endang, M.Pd.');
        $response->assertJsonPath('logs.0.duty_type', 'Piket');
        $response->assertJsonPath('logs.0.status', 'present');
    }

    /**
     * TEST 15: Edit Status Hadir -> Sakit -> Izin -> Alfa & Real-time Totals.
     */
    public function test_15_edit_status_and_recalculate_totals(): void
    {
        $class = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        $student = Student::create(['class_id' => $class->id, 'nis' => '1001', 'name' => 'Siti Aminah', 'gender' => 'P', 'status' => 'active']);

        // 1. Awalnya Hadir
        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-03',
            'check_in' => '06:45:00',
            'status' => 'present',
            'source' => 'fingerprint',
        ]);

        // 2. Ubah Hadir -> Sakit
        $res1 = $this->actingAs($this->admin)->postJson(route('recap.update-status'), [
            'person_type' => 'student',
            'person_id' => $student->id,
            'date' => '2026-08-03',
            'status' => 'sick',
            'notes' => 'Demam tinggi',
        ]);

        $res1->assertStatus(200);
        $res1->assertJsonPath('code', 'S');
        $res1->assertJsonPath('totals.s', 1);
        $res1->assertJsonPath('totals.h', 0);

        // 3. Ubah Sakit -> Izin
        $res2 = $this->actingAs($this->admin)->postJson(route('recap.update-status'), [
            'person_type' => 'student',
            'person_id' => $student->id,
            'date' => '2026-08-03',
            'status' => 'permission',
            'notes' => 'Izin menjenguk keluarga',
        ]);

        $res2->assertStatus(200);
        $res2->assertJsonPath('code', 'I');
        $res2->assertJsonPath('totals.i', 1);
        $res2->assertJsonPath('totals.s', 0);

        // 4. Ubah Izin -> Alfa
        $res3 = $this->actingAs($this->admin)->postJson(route('recap.update-status'), [
            'person_type' => 'student',
            'person_id' => $student->id,
            'date' => '2026-08-03',
            'status' => 'absent',
            'notes' => 'Koreksi Alfa',
        ]);

        $res3->assertStatus(200);
        $res3->assertJsonPath('code', 'A');
        $res3->assertJsonPath('totals.i', 0);
    }

    /**
     * TEST 16: Data Fingerprint (Check-in, Check-out, Device, Source) Tidak Boleh Hilang saat diedit.
     */
    public function test_16_fingerprint_data_preserved_when_status_edited(): void
    {
        $class = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        $student = Student::create(['class_id' => $class->id, 'nis' => '1002', 'name' => 'Rian Hidayat', 'gender' => 'L', 'status' => 'active']);

        $att = Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-04',
            'check_in' => '07:35:00',
            'check_out' => '14:00:00',
            'status' => 'late',
            'device' => 'ZKTeco ZK4500',
            'source' => 'fingerprint',
        ]);

        // Admin mengoreksi Terlambat -> Hadir
        $res = $this->actingAs($this->admin)->postJson(route('recap.update-status'), [
            'person_type' => 'student',
            'person_id' => $student->id,
            'date' => '2026-08-04',
            'status' => 'present',
            'notes' => 'Dispensasi piket',
        ]);

        $res->assertStatus(200);

        $freshAtt = $att->fresh();
        $this->assertEquals('present', $freshAtt->status);
        $this->assertEquals('07:35:00', $freshAtt->check_in);
        $this->assertEquals('14:00:00', $freshAtt->check_out);
        $this->assertEquals('ZKTeco ZK4500', $freshAtt->device);
        $this->assertEquals('fingerprint', $freshAtt->source);
        $this->assertEquals($this->admin->id, $freshAtt->updated_by);
    }

    /**
     * TEST 17: Audit Perubahan (AttendanceAuditLog) tercatat dengan benar.
     */
    public function test_17_audit_log_recorded_on_status_change(): void
    {
        $class = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        $student = Student::create(['class_id' => $class->id, 'nis' => '1003', 'name' => 'Citra Dewi', 'gender' => 'P', 'status' => 'active']);

        $att = Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-05',
            'status' => 'absent',
            'source' => 'system',
        ]);

        $this->actingAs($this->admin)->postJson(route('recap.update-status'), [
            'person_type' => 'student',
            'person_id' => $student->id,
            'date' => '2026-08-05',
            'status' => 'sick',
            'notes' => 'Surat dokter terlampir',
        ]);

        $this->assertDatabaseHas('attendance_audit_logs', [
            'attendance_id' => $att->id,
            'user_id' => $this->admin->id,
            'old_status' => 'absent',
            'new_status' => 'sick',
            'notes' => 'Surat dokter terlampir',
        ]);
    }

    /**
     * TEST 18: Validasi - Hari Libur & Non-Working Day tidak dapat dijadikan Alfa.
     */
    public function test_18_holiday_and_non_working_day_cannot_be_set_to_alfa(): void
    {
        $class = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        $student = Student::create(['class_id' => $class->id, 'nis' => '1004', 'name' => 'Doni Pratama', 'gender' => 'L', 'status' => 'active']);

        Holiday::create([
            'name' => 'Hari Libur Nasional',
            'date' => '2026-08-17',
            'is_active' => true,
        ]);

        // Coba set Alfa pada hari libur -> Rejected
        $resHoliday = $this->actingAs($this->admin)->postJson(route('recap.update-status'), [
            'person_type' => 'student',
            'person_id' => $student->id,
            'date' => '2026-08-17',
            'status' => 'absent',
        ]);
        $resHoliday->assertStatus(422);

        // Coba set Alfa pada hari Minggu (non-working) -> Rejected
        $resSunday = $this->actingAs($this->admin)->postJson(route('recap.update-status'), [
            'person_type' => 'student',
            'person_id' => $student->id,
            'date' => '2026-08-23', // Minggu
            'status' => 'absent',
        ]);
        $resSunday->assertStatus(422);
    }

    /**
     * TEST 19: Validasi - Guru tanpa jadwal tidak dapat diubah menjadi Alfa.
     */
    public function test_19_unscheduled_teacher_cannot_be_set_to_alfa(): void
    {
        $teacher = Teacher::create(['nip' => '3003', 'name' => 'Bambang, S.Kom.', 'gender' => 'L', 'status' => 'active']);

        // Bambang hanya punya jadwal Selasa (2)
        TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => 2,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        // Coba set Alfa pada hari Rabu (3 - tanpa jadwal) -> Rejected
        $res = $this->actingAs($this->admin)->postJson(route('recap.update-status'), [
            'person_type' => 'teacher',
            'person_id' => $teacher->id,
            'date' => '2026-08-05', // Rabu
            'status' => 'absent',
        ]);
        $res->assertStatus(422);

        // Tapi pada hari Selasa (2 - ada jadwal) -> Bisa diedit oleh Admin
        $resTuesday = $this->actingAs($this->admin)->postJson(route('recap.update-status'), [
            'person_type' => 'teacher',
            'person_id' => $teacher->id,
            'date' => '2026-08-04', // Selasa
            'status' => 'permission',
            'notes' => 'Izin seminar',
        ]);
        $resTuesday->assertStatus(200);
        $this->assertEquals('permission', $resTuesday->json('status'));
    }

    /**
     * TEST 20: Admin & Operator Permission Check.
     */
    public function test_20_admin_and_operator_permissions(): void
    {
        // Admin can access recap view
        $this->actingAs($this->admin)->get(route('recap.students'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('recap.teachers'))->assertStatus(200);

        // Operator can access recap view (Read Only)
        $this->actingAs($this->operator)->get(route('recap.students'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('recap.teachers'))->assertStatus(200);

        // Operator CANNOT edit status in recap (403 Forbidden)
        $class = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        $student = Student::create(['class_id' => $class->id, 'nis' => '1009', 'name' => 'Test Siswa', 'gender' => 'L', 'status' => 'active']);

        $resOperator = $this->actingAs($this->operator)->postJson(route('recap.update-status'), [
            'person_type' => 'student',
            'person_id' => $student->id,
            'date' => '2026-08-03',
            'status' => 'sick',
        ]);
        $resOperator->assertForbidden();

        // Admin CAN edit status in recap
        $resAdmin = $this->actingAs($this->admin)->postJson(route('recap.update-status'), [
            'person_type' => 'student',
            'person_id' => $student->id,
            'date' => '2026-08-03',
            'status' => 'sick',
        ]);
        $resAdmin->assertStatus(200);
    }
}
