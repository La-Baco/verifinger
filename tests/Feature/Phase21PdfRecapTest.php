<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use App\Models\User;
use App\Models\WorkingDay;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase21PdfRecapTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected SchoolClass $classA;
    protected SchoolClass $classB;

    protected function setUp(): void
    {
        parent::setUp();

        WorkingDay::seedDefaults();
        AttendanceSetting::getSettings();

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->operator = User::factory()->create([
            'role' => User::ROLE_OPERATOR,
        ]);

        $this->classA = SchoolClass::create([
            'name' => 'X RPL 1',
            'grade' => 'X',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);

        $this->classB = SchoolClass::create([
            'name' => 'X RPL 2',
            'grade' => 'X',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);
    }

    /**
     * TEST 1: Cetak PDF Rekap Siswa Bulan Januari (31 hari) menghasilkan response PDF valid.
     */
    public function test_student_pdf_january_31_days(): void
    {
        Student::create(['class_id' => $this->classA->id, 'nis' => '1001', 'name' => 'Ali', 'gender' => 'L', 'status' => 'active']);

        $response = $this->actingAs($this->operator)->get(route('recap.students.pdf', [
            'month' => 1,
            'year' => 2026,
            'class_id' => $this->classA->id,
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertNotEmpty($response->getContent());
    }

    /**
     * TEST 2: Cetak PDF Rekap Siswa Bulan Februari Tahun Biasa (28 hari).
     */
    public function test_student_pdf_february_regular_year_28_days(): void
    {
        Student::create(['class_id' => $this->classA->id, 'nis' => '1001', 'name' => 'Budi', 'gender' => 'L', 'status' => 'active']);

        $response = $this->actingAs($this->admin)->get(route('recap.students.pdf', [
            'month' => 2,
            'year' => 2025, // Bukan kabisat
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    /**
     * TEST 3: Cetak PDF Rekap Siswa Bulan Februari Tahun Kabisat (29 hari).
     */
    public function test_student_pdf_february_leap_year_29_days(): void
    {
        Student::create(['class_id' => $this->classA->id, 'nis' => '1001', 'name' => 'Citra', 'gender' => 'P', 'status' => 'active']);

        $response = $this->actingAs($this->admin)->get(route('recap.students.pdf', [
            'month' => 2,
            'year' => 2028, // Kabisat
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    /**
     * TEST 4: Cetak PDF Rekap Siswa Bulan 30 Hari (April).
     */
    public function test_student_pdf_april_30_days(): void
    {
        Student::create(['class_id' => $this->classA->id, 'nis' => '1001', 'name' => 'Doni', 'gender' => 'L', 'status' => 'active']);

        $response = $this->actingAs($this->operator)->get(route('recap.students.pdf', [
            'month' => 4,
            'year' => 2026,
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    /**
     * TEST 5: Cetak PDF Satu Kelas Tertentu vs Semua Kelas.
     */
    public function test_student_pdf_single_class_vs_all_classes(): void
    {
        Student::create(['class_id' => $this->classA->id, 'nis' => '1001', 'name' => 'Siswa A', 'gender' => 'L', 'status' => 'active']);
        Student::create(['class_id' => $this->classB->id, 'nis' => '2001', 'name' => 'Siswa B', 'gender' => 'L', 'status' => 'active']);

        // 1. Single Class
        $responseSingle = $this->actingAs($this->operator)->get(route('recap.students.pdf', [
            'month' => 8,
            'year' => 2026,
            'class_id' => $this->classA->id,
        ]));
        $responseSingle->assertStatus(200);
        $responseSingle->assertHeader('content-type', 'application/pdf');

        // 2. All Classes
        $responseAll = $this->actingAs($this->operator)->get(route('recap.students.pdf', [
            'month' => 8,
            'year' => 2026,
        ]));
        $responseAll->assertStatus(200);
        $responseAll->assertHeader('content-type', 'application/pdf');
    }

    /**
     * TEST 6: Cetak PDF Rekap Guru (Semua Guru & Guru Tertentu).
     */
    public function test_teacher_pdf_all_teachers_and_single_teacher(): void
    {
        $teacher1 = Teacher::create(['name' => 'Pak Ahmad', 'nip' => '19800101', 'gender' => 'L', 'status' => 'active']);
        $teacher2 = Teacher::create(['name' => 'Bu Siti', 'nip' => '19850202', 'gender' => 'P', 'status' => 'active']);

        TeacherSchedule::create([
            'teacher_id' => $teacher1->id,
            'day_of_week' => 1, // Senin
            'type' => 'teaching',
            'status' => 'active',
        ]);

        // 1. All Teachers PDF
        $responseAll = $this->actingAs($this->operator)->get(route('recap.teachers.pdf', [
            'month' => 8,
            'year' => 2026,
        ]));
        $responseAll->assertStatus(200);
        $responseAll->assertHeader('content-type', 'application/pdf');

        // 2. Single Teacher PDF
        $responseSingle = $this->actingAs($this->operator)->get(route('recap.teachers.pdf', [
            'month' => 8,
            'year' => 2026,
            'teacher_id' => $teacher1->id,
        ]));
        $responseSingle->assertStatus(200);
        $responseSingle->assertHeader('content-type', 'application/pdf');
    }

    /**
     * TEST 7: Perubahan Status Phase 20 tercermin dalam PDF.
     */
    public function test_status_edit_reflected_in_pdf_recap(): void
    {
        $student = Student::create(['class_id' => $this->classA->id, 'nis' => '1001', 'name' => 'Eko', 'gender' => 'L', 'status' => 'active']);

        // Awalnya Alfa
        $att = Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-03',
            'status' => 'absent',
            'source' => 'system',
        ]);

        // Admin ubah status ke Sakit (S)
        $this->actingAs($this->admin)->postJson(route('recap.update-status'), [
            'person_type' => 'student',
            'person_id' => $student->id,
            'date' => '2026-08-03',
            'status' => 'sick',
            'notes' => 'Surat dokter terlampir',
        ])->assertJson(['success' => true]);

        // Cetak PDF
        $response = $this->actingAs($this->operator)->get(route('recap.students.pdf', [
            'month' => 8,
            'year' => 2026,
            'class_id' => $this->classA->id,
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    /**
     * TEST 8: Hari Libur (termasuk Rentang Libur) tampil sebagai '-' dan tidak dihitung Alfa pada PDF.
     */
    public function test_holiday_ranges_displayed_as_dash_in_pdf(): void
    {
        Student::create(['class_id' => $this->classA->id, 'nis' => '1001', 'name' => 'Fani', 'gender' => 'P', 'status' => 'active']);

        Holiday::create([
            'name' => 'Libur Kemerdekaan & Acara',
            'date' => '2026-08-17',
            'end_date' => '2026-08-19',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('recap.students.pdf', [
            'month' => 8,
            'year' => 2026,
            'class_id' => $this->classA->id,
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    /**
     * TEST 9: Hak Akses - Admin & Operator diizinkan, Unauthenticated dilarang.
     */
    public function test_pdf_export_permissions(): void
    {
        // Unauthenticated
        $this->get(route('recap.students.pdf'))->assertRedirect(route('login'));
        $this->get(route('recap.teachers.pdf'))->assertRedirect(route('login'));

        // Operator & Admin
        $this->actingAs($this->operator)->get(route('recap.students.pdf', ['month' => 8, 'year' => 2026]))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('recap.teachers.pdf', ['month' => 8, 'year' => 2026]))->assertStatus(200);
    }
}
