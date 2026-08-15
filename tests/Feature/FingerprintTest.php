<?php

namespace Tests\Feature;

use App\Models\Fingerprint;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FingerprintTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_student_can_have_multiple_fingerprints(): void
    {
        $student = Student::create([
            'nis' => '1001',
            'name' => 'Ahmad',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $fp1 = $student->fingerprints()->create([
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'SAMPLE_TEMPLATE_DATA_1',
        ]);

        $fp2 = $student->fingerprints()->create([
            'finger_name' => 'Telunjuk Kanan',
            'finger_index' => 2,
            'template' => 'SAMPLE_TEMPLATE_DATA_2',
        ]);

        $this->assertCount(2, $student->fresh()->fingerprints);
        $this->assertEquals('Ahmad', $fp1->fingerable->name);
    }

    public function test_teacher_can_have_multiple_fingerprints(): void
    {
        $teacher = Teacher::create([
            'nip' => '198001012005011001',
            'name' => 'Pak Guru',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $fp = $teacher->fingerprints()->create([
            'finger_name' => 'Jempol Kiri',
            'finger_index' => 6,
            'template' => 'SAMPLE_TEMPLATE_DATA_TEACHER',
        ]);

        $this->assertCount(1, $teacher->fresh()->fingerprints);
        $this->assertEquals('Pak Guru', $fp->fingerable->name);
    }

    public function test_can_view_fingerprint_test_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('fingerprint.test'));

        $response->assertStatus(200);
        $response->assertSee('Pengujian Perangkat ZK4500');
    }

    public function test_can_view_fingerprint_identify_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('fingerprint.identify'));

        $response->assertStatus(200);
        $response->assertSee('Identifikasi Biometrik (1:N)');
    }

    public function test_can_view_student_fingerprint_enroll_page(): void
    {
        $student = Student::create([
            'nis' => '1001',
            'name' => 'Budi',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->get(route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id]));

        $response->assertStatus(200);
        $response->assertSee('Daftarkan Sidik Jari: Budi');
    }

    public function test_can_delete_registered_fingerprint(): void
    {
        $student = Student::create([
            'nis' => '1001',
            'name' => 'Budi',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $fp = $student->fingerprints()->create([
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'DUMMY_TEMPLATE',
        ]);

        $response = $this->actingAs($this->user)->delete(route('fingerprint.destroy', $fp));

        $this->assertDatabaseMissing('fingerprints', [
            'id' => $fp->id,
        ]);

        $response->assertRedirect(route('students.show', $student));
    }
}
