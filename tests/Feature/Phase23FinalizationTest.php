<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase23FinalizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        \App\Models\AttendanceSetting::getSettings();
        \App\Models\WorkingDay::seedDefaults();

        $this->admin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'admin@test.com',
            'role' => 'admin',
        ]);

        $this->operator = User::factory()->create([
            'name' => 'Front Office Operator',
            'email' => 'operator@test.com',
            'role' => 'operator',
        ]);
    }

    /**
     * TEST 1: Admin Dashboard and Operator Dashboard render successfully.
     */
    public function test_dashboards_render_for_admin_and_operator(): void
    {
        $responseAdmin = $this->actingAs($this->admin)->get(route('dashboard'));
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('Selamat datang, Super Administrator');
        $responseAdmin->assertSee('Ringkasan Data Master');
        $responseAdmin->assertSee('Total Siswa Aktif');
        $responseAdmin->assertSee('Total Guru');

        $responseOp = $this->actingAs($this->operator)->get(route('dashboard'));
        $responseOp->assertStatus(200);
        $responseOp->assertSee('Selamat datang, Front Office Operator');
        $responseOp->assertSee('Absensi Live');
    }

    /**
     * TEST 2: Admin has full CRUD access to Master Data (Students, Teachers, Classes).
     */
    public function test_admin_has_full_crud_access_to_master_data(): void
    {
        $class = SchoolClass::create([
            'name' => 'XII RPL 1',
            'grade' => 'XII',
            'academic_year' => '2025/2026',
            'status' => 'active',
        ]);

        // Student CRUD by Admin
        $createStudentRes = $this->actingAs($this->admin)->post(route('students.store'), [
            'nis' => '1001',
            'name' => 'Siswa Satu',
            'class_id' => $class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);
        $student = Student::where('nis', '1001')->first();
        $createStudentRes->assertRedirect(route('students.show', $student));
        $this->assertDatabaseHas('students', ['nis' => '1001', 'name' => 'Siswa Satu']);

        $this->actingAs($this->admin)->get(route('students.show', $student))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('students.edit', $student))->assertStatus(200);

        // Teacher CRUD by Admin
        $createTeacherRes = $this->actingAs($this->admin)->post(route('teachers.store'), [
            'nip' => 'T1001',
            'name' => 'Guru Satu',
            'gender' => 'P',
            'status' => 'active',
        ]);
        $teacher = Teacher::where('nip', 'T1001')->first();
        $createTeacherRes->assertRedirect(route('teachers.show', $teacher));
        $this->assertDatabaseHas('teachers', ['nip' => 'T1001', 'name' => 'Guru Satu']);

        $this->actingAs($this->admin)->get(route('teachers.show', $teacher))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('teachers.edit', $teacher))->assertStatus(200);

        // Class CRUD by Admin
        $this->actingAs($this->admin)->get(route('classes.show', $class))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('classes.edit', $class))->assertStatus(200);
    }

    /**
     * TEST 3: Operator can VIEW Master Data, but gets 403 on create/store/edit/update/delete.
     */
    public function test_operator_has_read_only_access_to_master_data(): void
    {
        $class = SchoolClass::create([
            'name' => 'X TKJ 1',
            'grade' => 'X',
            'academic_year' => '2025/2026',
            'status' => 'active',
        ]);

        $student = Student::create([
            'nis' => '2001',
            'name' => 'Siswa Read Only',
            'class_id' => $class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        $teacher = Teacher::create([
            'nip' => 'T2001',
            'name' => 'Guru Read Only',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Operator CAN View
        $this->actingAs($this->operator)->get(route('students.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('students.show', $student))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('teachers.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('teachers.show', $teacher))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('classes.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('classes.show', $class))->assertStatus(200);

        // Operator CANNOT Create / Store / Edit / Update / Delete
        $this->actingAs($this->operator)->get(route('students.create'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('students.store'), [])->assertStatus(403);
        $this->actingAs($this->operator)->get(route('students.edit', $student))->assertStatus(403);
        $this->actingAs($this->operator)->put(route('students.update', $student), [])->assertStatus(403);
        $this->actingAs($this->operator)->delete(route('students.destroy', $student))->assertStatus(403);

        $this->actingAs($this->operator)->get(route('teachers.create'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('teachers.store'), [])->assertStatus(403);
        $this->actingAs($this->operator)->get(route('teachers.edit', $teacher))->assertStatus(403);
        $this->actingAs($this->operator)->put(route('teachers.update', $teacher), [])->assertStatus(403);
        $this->actingAs($this->operator)->delete(route('teachers.destroy', $teacher))->assertStatus(403);

        $this->actingAs($this->operator)->get(route('classes.create'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('classes.store'), [])->assertStatus(403);
        $this->actingAs($this->operator)->get(route('classes.edit', $class))->assertStatus(403);
        $this->actingAs($this->operator)->put(route('classes.update', $class), [])->assertStatus(403);
        $this->actingAs($this->operator)->delete(route('classes.destroy', $class))->assertStatus(403);
    }

    /**
     * TEST 4: School Settings & User Management restricted to Admin only.
     */
    public function test_school_settings_and_user_management_access_control(): void
    {
        // Admin can access School Settings & Users
        $this->actingAs($this->admin)->get(route('settings.school.edit'))->assertStatus(200);
        $this->actingAs($this->admin)->put(route('settings.school.update'), [
            'school_name' => 'SMA ISLAM BAITURRAHMAN TEST',
            'school_address' => 'Jl. Test No. 123',
            'headmaster_name' => 'Dr. H. Ahmad, M.Pd.',
            'academic_year' => '2025/2026',
            'semester' => 'Ganjil',
        ])->assertRedirect(route('settings.school.edit'));

        $this->actingAs($this->admin)->get(route('users.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('users.create'))->assertStatus(200);
        $this->actingAs($this->admin)->post(route('users.store'), [
            'name' => 'New User',
            'email' => 'newuser@test.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'operator',
        ])->assertRedirect(route('users.index'));

        // Operator is completely blocked from School Settings & Users
        $this->actingAs($this->operator)->get(route('settings.school.edit'))->assertStatus(403);
        $this->actingAs($this->operator)->put(route('settings.school.update'), [])->assertStatus(403);

        $this->actingAs($this->operator)->get(route('users.index'))->assertStatus(403);
        $this->actingAs($this->operator)->get(route('users.create'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('users.store'), [])->assertStatus(403);
    }

    /**
     * TEST 5: Fingerprint Registration Hub access control.
     */
    public function test_fingerprint_registration_hub_access_control(): void
    {
        // Admin can access registration hub
        $this->actingAs($this->admin)->get(route('fingerprint.registration'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('fingerprint.registration', ['type' => 'teacher']))->assertStatus(200);

        // Operator cannot access registration hub or enrollment
        $this->actingAs($this->operator)->get(route('fingerprint.registration'))->assertStatus(403);
    }

    /**
     * TEST 6: Teacher schedules access control.
     */
    public function test_teacher_schedules_access_control(): void
    {
        $teacher = Teacher::create([
            'nip' => 'T3001',
            'name' => 'Guru Jadwal',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $schedule = TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => 1,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        // Operator can view schedules and detail
        $this->actingAs($this->operator)->get(route('teacher-schedules.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('teacher-schedules.show', $schedule))->assertStatus(200);

        // Operator cannot create/edit/delete schedules
        $this->actingAs($this->operator)->get(route('teacher-schedules.create'))->assertStatus(403);
        $this->actingAs($this->operator)->get(route('teacher-schedules.edit', $schedule))->assertStatus(403);
        $this->actingAs($this->operator)->delete(route('teacher-schedules.destroy', $schedule))->assertStatus(403);
    }
}
