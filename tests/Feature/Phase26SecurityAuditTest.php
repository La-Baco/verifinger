<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Fingerprint;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase26SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        \App\Models\AttendanceSetting::getSettings();
        \App\Models\WorkingDay::seedDefaults();

        $this->admin = User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@security.sch.id',
            'role' => 'admin',
        ]);

        $this->operator = User::factory()->create([
            'name' => 'Operator Staf',
            'email' => 'operator@security.sch.id',
            'role' => 'operator',
        ]);

        $this->class = SchoolClass::create([
            'name' => 'XI RPL 2',
            'grade' => 'XI',
            'academic_year' => '2025/2026',
            'status' => 'active',
        ]);
    }

    /**
     * TEST 1: Unauthenticated Guest access protection.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/students')->assertRedirect(route('login'));
        $this->get('/teachers')->assertRedirect(route('login'));
        $this->get('/settings/backup')->assertRedirect(route('login'));
        $this->get('/settings/audit-logs')->assertRedirect(route('login'));
    }

    /**
     * TEST 2: Operator is strictly READ-ONLY on Master Data and Academic Schedules.
     */
    public function test_operator_is_forbidden_from_modifying_master_data_and_schedules(): void
    {
        $student = Student::create(['nis' => '101', 'name' => 'Siswa 1', 'class_id' => $this->class->id, 'gender' => 'L', 'status' => 'active']);
        $teacher = Teacher::create(['nip' => '201', 'name' => 'Guru 1', 'gender' => 'L', 'status' => 'active']);
        $schedule = TeacherSchedule::create(['teacher_id' => $teacher->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);

        // 1. Students CRUD
        $this->actingAs($this->operator)->get(route('students.create'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('students.store'), [])->assertStatus(403);
        $this->actingAs($this->operator)->get(route('students.edit', $student))->assertStatus(403);
        $this->actingAs($this->operator)->put(route('students.update', $student), [])->assertStatus(403);
        $this->actingAs($this->operator)->delete(route('students.destroy', $student))->assertStatus(403);

        // 2. Teachers CRUD
        $this->actingAs($this->operator)->get(route('teachers.create'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('teachers.store'), [])->assertStatus(403);
        $this->actingAs($this->operator)->get(route('teachers.edit', $teacher))->assertStatus(403);
        $this->actingAs($this->operator)->put(route('teachers.update', $teacher), [])->assertStatus(403);
        $this->actingAs($this->operator)->delete(route('teachers.destroy', $teacher))->assertStatus(403);

        // 3. Classes CRUD
        $this->actingAs($this->operator)->get(route('classes.create'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('classes.store'), [])->assertStatus(403);
        $this->actingAs($this->operator)->get(route('classes.edit', $this->class))->assertStatus(403);
        $this->actingAs($this->operator)->put(route('classes.update', $this->class), [])->assertStatus(403);
        $this->actingAs($this->operator)->delete(route('classes.destroy', $this->class))->assertStatus(403);

        // 4. Teacher Schedules CRUD
        $this->actingAs($this->operator)->get(route('teacher-schedules.create'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('teacher-schedules.store'), [])->assertStatus(403);
        $this->actingAs($this->operator)->get(route('teacher-schedules.edit', $schedule))->assertStatus(403);
        $this->actingAs($this->operator)->put(route('teacher-schedules.update', $schedule), [])->assertStatus(403);
        $this->actingAs($this->operator)->delete(route('teacher-schedules.destroy', $schedule))->assertStatus(403);
    }

    /**
     * TEST 3: Operator is strictly FORBIDDEN from Settings, Users, Backup, and Audit Logs.
     */
    public function test_operator_is_forbidden_from_admin_modules(): void
    {
        $student = Student::create(['nis' => '102', 'name' => 'Siswa 2', 'class_id' => $this->class->id, 'gender' => 'L', 'status' => 'active']);
        $fp = \App\Models\Fingerprint::create([
            'person_type' => Student::class,
            'person_id' => $student->id,
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 0,
            'template' => 'dummy-template',
        ]);

        // Settings update
        $this->actingAs($this->operator)->put(route('settings.attendance.update'), [])->assertStatus(403);
        $this->actingAs($this->operator)->get(route('settings.working-days.edit'))->assertStatus(403);
        $this->actingAs($this->operator)->put(route('settings.working-days.update'), [])->assertStatus(403);
        $this->actingAs($this->operator)->get(route('settings.school.edit'))->assertStatus(403);
        $this->actingAs($this->operator)->put(route('settings.school.update'), [])->assertStatus(403);

        // User Management
        $this->actingAs($this->operator)->get(route('users.index'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('users.store'), [])->assertStatus(403);

        // Backup & Restore
        $this->actingAs($this->operator)->get(route('settings.backup.index'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('settings.backup.store'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('settings.backup.restore'), [])->assertStatus(403);

        // Audit Logs
        $this->actingAs($this->operator)->get(route('settings.audit-logs.index'))->assertStatus(403);

        // Fingerprint Enrollment
        $this->actingAs($this->operator)->get(route('fingerprint.registration'))->assertStatus(403);
        $this->actingAs($this->operator)->get(route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id]))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('fingerprint.enroll.store', ['type' => 'student', 'id' => $student->id]), [])->assertStatus(403);
        $this->actingAs($this->operator)->delete(route('fingerprint.destroy', $fp))->assertStatus(403);
    }

    /**
     * TEST 4: Operator CAN access operational attendance features and read-only views.
     */
    public function test_operator_can_access_allowed_operational_routes(): void
    {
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
    }

    /**
     * TEST 5: Audit Log automatically records administrative actions and is visible to Admin.
     */
    public function test_audit_log_recording_and_admin_view(): void
    {
        // 1. Admin creates a student -> Audit Log created
        $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => '7777',
            'name' => 'Dimas Anggara',
            'class_id' => $this->class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'Tambah Data Siswa',
            'target_type' => 'Student',
        ]);

        // 2. Admin views Audit Log page
        $res = $this->actingAs($this->admin)->get(route('settings.audit-logs.index'));
        $res->assertStatus(200);
        $res->assertSee('Audit Log Aktivitas Sistem');
        $res->assertSee('Tambah Data Siswa');
        $res->assertSee('Dimas Anggara');
    }
}
