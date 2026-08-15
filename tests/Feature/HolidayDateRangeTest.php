<?php

namespace Tests\Feature;

use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Models\WorkingDay;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HolidayDateRangeTest extends TestCase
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
     * TEST 1: Admin dapat membuat hari libur dengan rentang tanggal (Start Date to End Date).
     */
    public function test_admin_can_create_holiday_with_date_range(): void
    {
        $response = $this->actingAs($this->admin)->post(route('settings.holidays.store'), [
            'date' => '2026-03-20',
            'end_date' => '2026-03-25',
            'name' => 'Libur Hari Raya Idul Fitri',
            'description' => 'Cuti bersama dan libur nasional',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('settings.holidays.index'));

        /** @var Holiday $holiday */
        $holiday = Holiday::where('name', 'Libur Hari Raya Idul Fitri')->first();
        $this->assertNotNull($holiday);
        $this->assertEquals('2026-03-20', Carbon::parse($holiday->date)->format('Y-m-d'));
        $this->assertEquals('2026-03-25', Carbon::parse($holiday->end_date)->format('Y-m-d'));
        $this->assertTrue($holiday->is_active);
        $this->assertTrue($holiday->is_range);
        $this->assertEquals(6, $holiday->total_days);
    }

    /**
     * TEST 2: Validasi - Tanggal Selesai tidak boleh mendahului Tanggal Mulai.
     */
    public function test_end_date_cannot_be_before_start_date(): void
    {
        $response = $this->actingAs($this->admin)->post(route('settings.holidays.store'), [
            'date' => '2026-03-25',
            'end_date' => '2026-03-20', // Invalid: end_date < date
            'name' => 'Libur Invalid',
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors(['end_date']);
    }

    /**
     * TEST 3: Setiap tanggal dalam rentang hari libur dikenali sebagai Holiday oleh sistem.
     */
    public function test_every_date_in_holiday_range_is_recognized(): void
    {
        Holiday::create([
            'name' => 'Libur Akhir Semester Ganjil',
            'date' => '2026-12-20',
            'end_date' => '2026-12-24',
            'is_active' => true,
        ]);

        // Tanggal 19 Desember -> Bukan libur
        $this->assertNull(Holiday::forDate('2026-12-19'));

        // Tanggal 20, 21, 22, 23, 24 Desember -> Libur
        for ($d = 20; $d <= 24; $d++) {
            $h = Holiday::forDate("2026-12-{$d}");
            $this->assertNotNull($h, "Tanggal 2026-12-{$d} harus dikenali sebagai hari libur");
            $this->assertEquals('Libur Akhir Semester Ganjil', $h->name);
        }

        // Tanggal 25 Desember -> Bukan bagian dari libur ini
        $this->assertNull(Holiday::forDate('2026-12-25'));
    }

    /**
     * TEST 4: Presensi ditolak saat berada dalam rentang hari libur.
     */
    public function test_attendance_rejected_during_holiday_range(): void
    {
        $class = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        $student = Student::create(['class_id' => $class->id, 'nis' => '1001', 'name' => 'Budi', 'gender' => 'L', 'status' => 'active']);

        Holiday::create([
            'name' => 'Libur Hari Raya',
            'date' => '2026-08-03', // Senin
            'end_date' => '2026-08-05', // Rabu
            'is_active' => true,
        ]);

        // Coba scan pada hari Selasa (2026-08-04 - dalam rentang libur)
        $tuesday = Carbon::parse('2026-08-04 06:45:00');
        $result = $this->service->processFingerprintAttendance(
            personType: Student::class,
            personId: $student->id,
            score: 85,
            fingerName: 'Jari Telunjuk Kanan',
            device: 'ZK4500 USB',
            customTime: $tuesday
        );

        $this->assertFalse($result->success);
        $this->assertEquals('holiday', $result->action);
    }

    /**
     * TEST 5: Rekap Bulanan Siswa menampilkan '-' pada seluruh tanggal dalam rentang libur.
     */
    public function test_student_monthly_recap_displays_dash_for_entire_holiday_range(): void
    {
        $class = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        Student::create(['class_id' => $class->id, 'nis' => '1001', 'name' => 'Ahmad', 'gender' => 'L', 'status' => 'active']);

        Holiday::create([
            'name' => 'Libur Ujian Sekolah',
            'date' => '2026-08-10', // Senin
            'end_date' => '2026-08-12', // Rabu
            'is_active' => true,
        ]);

        $recap = $this->service->getStudentMonthlyRecap(8, 2026, $class->id);
        $studentRow = $recap['class_matrices'][$class->id]['student_rows'][0];

        // Tanggal 10, 11, 12 Agustus harus '-' dengan keterangan Libur
        for ($d = 10; $d <= 12; $d++) {
            $this->assertEquals('-', $studentRow['days'][$d]['code']);
            $this->assertEquals('off_day', $studentRow['days'][$d]['status']);
            $this->assertStringContainsString('Libur: Libur Ujian Sekolah', $studentRow['days'][$d]['label']);
        }
    }

    /**
     * TEST 6: Admin dapat mengupdate rentang tanggal hari libur.
     */
    public function test_admin_can_update_holiday_date_range(): void
    {
        $holiday = Holiday::create([
            'name' => 'Libur Maulid',
            'date' => '2026-09-15',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->put(route('settings.holidays.update', $holiday), [
            'date' => '2026-09-15',
            'end_date' => '2026-09-16', // Diperpanjang menjadi 2 hari
            'name' => 'Libur & Cuti Bersama Maulid',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('settings.holidays.index'));

        /** @var Holiday $fresh */
        $fresh = $holiday->fresh();
        $this->assertEquals('2026-09-15', Carbon::parse($fresh->date)->format('Y-m-d'));
        $this->assertEquals('2026-09-16', Carbon::parse($fresh->end_date)->format('Y-m-d'));
        $this->assertEquals('Libur & Cuti Bersama Maulid', $fresh->name);
        $this->assertTrue($fresh->is_range);
        $this->assertEquals(2, $fresh->total_days);
    }
}
