<?php

namespace Tests\Feature;

use App\Models\Attendance;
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
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class Phase15Test extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected AttendanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->service = app(AttendanceService::class);

        // Seed defaults
        AttendanceSetting::getSettings()->update([
            'check_in_start' => '05:00',
            'official_check_in_time' => '07:00',
            'check_in_end' => '09:00',
            'check_out_start' => '13:00',
            'check_out_end' => '18:00',
            'late_tolerance' => 15,
            'cooldown_seconds' => 30,
        ]);

        WorkingDay::seedDefaults();
    }

    public function test_classes_crud_works_properly(): void
    {
        // 1. Create Class
        $response = $this->actingAs($this->user)->post(route('classes.store'), [
            'name' => 'RPL 1',
            'grade' => 'X',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);
        $response->assertRedirect(route('classes.index'));
        $this->assertDatabaseHas('classes', ['name' => 'RPL 1', 'grade' => 'X']);

        $class = SchoolClass::where('name', 'RPL 1')->first();
        $this->assertEquals('X RPL 1', $class->full_name);

        // 2. Edit Class
        $updateResponse = $this->actingAs($this->user)->put(route('classes.update', $class), [
            'name' => 'RPL 1 Unggulan',
            'grade' => 'X',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);
        $updateResponse->assertRedirect(route('classes.index'));
        $this->assertDatabaseHas('classes', ['name' => 'RPL 1 Unggulan']);

        // 3. Delete Class
        $deleteResponse = $this->actingAs($this->user)->delete(route('classes.destroy', $class));
        $deleteResponse->assertRedirect(route('classes.index'));
        $this->assertDatabaseMissing('classes', ['id' => $class->id]);
    }

    public function test_student_can_be_assigned_and_moved_between_classes_without_affecting_fingerprints(): void
    {
        $classA = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        $classB = SchoolClass::create(['name' => 'RPL 2', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);

        $student = Student::create([
            'class_id' => $classA->id,
            'nis' => '20260001',
            'name' => 'Ahmad Santoso',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $fp = $student->fingerprints()->create([
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'SAMPLE_FP_TEMPLATE_DATA',
        ]);

        $this->assertEquals('X RPL 1', $student->fresh()->schoolClass->full_name);
        $this->assertCount(1, $student->fresh()->fingerprints);

        // Move student from Class A to Class B
        $student->update(['class_id' => $classB->id]);

        $this->assertEquals('X RPL 2', $student->fresh()->schoolClass->full_name);
        $this->assertCount(1, $student->fresh()->fingerprints);
        $this->assertEquals('SAMPLE_FP_TEMPLATE_DATA', $student->fresh()->fingerprints->first()->template);
    }

    public function test_student_filter_by_class(): void
    {
        $classA = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        $classB = SchoolClass::create(['name' => 'TKJ 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);

        Student::create(['class_id' => $classA->id, 'nis' => '1001', 'name' => 'Budi RPL', 'gender' => 'L', 'status' => 'active']);
        Student::create(['class_id' => $classB->id, 'nis' => '1002', 'name' => 'Citra TKJ', 'gender' => 'P', 'status' => 'active']);

        $response = $this->actingAs($this->user)->get(route('students.index', ['class_id' => $classA->id]));
        $response->assertStatus(200);
        $response->assertSee('Budi RPL');
        $response->assertDontSee('Citra TKJ');
    }

    public function test_holidays_crud_and_toggle(): void
    {
        $response = $this->actingAs($this->user)->post(route('settings.holidays.store'), [
            'date' => '2026-08-17',
            'name' => 'Hari Kemerdekaan RI',
            'description' => 'Libur Nasional 17 Agustus',
            'is_active' => true,
        ]);
        $response->assertRedirect(route('settings.holidays.index'));
        $this->assertDatabaseHas('holidays', ['name' => 'Hari Kemerdekaan RI', 'is_active' => 1]);

        $holiday = Holiday::whereDate('date', '2026-08-17')->first();
        $this->assertNotNull($holiday);

        // Toggle inactive
        $this->actingAs($this->user)->patch(route('settings.holidays.toggle', $holiday));
        $this->assertFalse($holiday->fresh()->is_active);

        // Toggle active again
        $this->actingAs($this->user)->patch(route('settings.holidays.toggle', $holiday));
        $this->assertTrue($holiday->fresh()->is_active);
    }

    public function test_attendance_on_monday_working_day_is_successful(): void
    {
        $student = Student::create([
            'nis' => '1001',
            'name' => 'Ahmad',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Monday 2026-08-10 at 06:45
        $monday = Carbon::create(2026, 8, 10, 6, 45, 0);
        $this->assertEquals(1, $monday->dayOfWeekIso); // Monday

        $result = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: $monday
        );

        $this->assertTrue($result->success);
        $this->assertEquals('checked_in', $result->action);
        $this->assertEquals('present', $result->status);
    }

    public function test_attendance_on_saturday_working_day_is_successful(): void
    {
        $student = Student::create([
            'nis' => '1002',
            'name' => 'Budi',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Saturday 2026-08-15 at 06:50
        $saturday = Carbon::parse('2026-08-15 07:00:00'); // Saturday
        $this->assertEquals(6, $saturday->dayOfWeekIso);

        $result = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: $saturday
        );

        $this->assertTrue($result->success);
        $this->assertEquals('checked_in', $result->action);
        $this->assertEquals('present', $result->status);
    }

    public function test_attendance_on_sunday_non_working_day_is_rejected(): void
    {
        $student = Student::create([
            'nis' => '1003',
            'name' => 'Citra',
            'gender' => 'P',
            'status' => 'active',
        ]);

        // Sunday 2026-08-16 at 07:00
        $sunday = Carbon::create(2026, 8, 16, 7, 0, 0);
        $this->assertEquals(7, $sunday->dayOfWeekIso); // Sunday

        $result = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: $sunday
        );

        $this->assertFalse($result->success);
        $this->assertEquals('non_working_day', $result->action);
        $this->assertDatabaseMissing('attendances', [
            'attendable_id' => $student->id,
        ]);
    }

    public function test_attendance_on_monday_holiday_is_rejected(): void
    {
        $student = Student::create([
            'nis' => '1004',
            'name' => 'Dewi',
            'gender' => 'P',
            'status' => 'active',
        ]);

        Holiday::create([
            'date' => '2026-08-17',
            'name' => 'Hari Kemerdekaan RI',
            'is_active' => true,
        ]);

        // Monday 2026-08-17 at 06:45
        $mondayHoliday = Carbon::create(2026, 8, 17, 6, 45, 0);

        $result = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: $mondayHoliday
        );

        $this->assertFalse($result->success);
        $this->assertEquals('holiday', $result->action);
        $this->assertDatabaseMissing('attendances', [
            'attendable_id' => $student->id,
        ]);
    }

    public function test_attendance_on_saturday_holiday_is_rejected(): void
    {
        $student = Student::create([
            'nis' => '1005',
            'name' => 'Eko',
            'gender' => 'L',
            'status' => 'active',
        ]);

        Holiday::create([
            'date' => '2026-08-15',
            'name' => 'Hari Libur Khusus Sabtu',
            'is_active' => true,
        ]);

        // Saturday 2026-08-15 at 06:45
        $saturdayHoliday = Carbon::create(2026, 8, 15, 6, 45, 0);

        $result = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: $saturdayHoliday
        );

        $this->assertFalse($result->success);
        $this->assertEquals('holiday', $result->action);
    }

    public function test_attendance_when_holiday_is_deactivated_becomes_available_again(): void
    {
        $student = Student::create([
            'nis' => '1006',
            'name' => 'Fajar',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $holiday = Holiday::create([
            'date' => '2026-08-17',
            'name' => 'Hari Kemerdekaan RI',
            'is_active' => false, // Deactivated
        ]);

        $monday = Carbon::create(2026, 8, 17, 6, 45, 0);

        $result = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: $monday
        );

        $this->assertTrue($result->success);
        $this->assertEquals('checked_in', $result->action);
    }

    public function test_deactivating_saturday_in_settings_rejects_saturday_scans(): void
    {
        $teacher = Teacher::create([
            'nip' => '19850101',
            'name' => 'Bu Guru',
            'gender' => 'P',
            'status' => 'active',
        ]);

        // Deactivate Saturday (6)
        WorkingDay::where('day_of_week', 6)->update(['is_active' => false]);

        \App\Models\TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => 6,
            'type' => \App\Models\TeacherSchedule::TYPE_DUTY,
            'status' => 'active',
        ]);

        $saturday = Carbon::create(2026, 8, 15, 6, 45, 0);

        $result = $this->service->processFingerprintAttendance(
            Teacher::class,
            $teacher->id,
            customTime: $saturday
        );

        $this->assertFalse($result->success);
        $this->assertEquals('non_working_day', $result->action);

        // Reactivate Saturday
        WorkingDay::where('day_of_week', 6)->update(['is_active' => true]);

        $result2 = $this->service->processFingerprintAttendance(
            Teacher::class,
            $teacher->id,
            customTime: $saturday
        );

        $this->assertTrue($result2->success);
        $this->assertEquals('checked_in', $result2->action);
    }
}
