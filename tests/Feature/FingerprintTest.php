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
        $response->assertSee('value="Jempol Kanan" data-index="1"', false);
    }

    public function test_enroll_page_auto_selects_finger_from_query_parameter(): void
    {
        $student = Student::create([
            'nis' => '1002',
            'name' => 'Dewi',
            'gender' => 'P',
            'status' => 'active',
        ]);

        // 1. Jempol Kanan
        $res1 = $this->actingAs($this->user)->get(route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id, 'finger' => 'Jempol Kanan']));
        $res1->assertStatus(200);
        $res1->assertSee('value="Jempol Kanan" data-index="1"', false);
        $res1->assertSee('selected', false);

        // 2. Telunjuk Kanan
        $res2 = $this->actingAs($this->user)->get(route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id, 'finger' => 'Telunjuk Kanan']));
        $res2->assertStatus(200);
        $res2->assertSee('value="Telunjuk Kanan" data-index="2"', false);
        $res2->assertSee('value="2"', false);

        // 3. Jari Tengah Kanan
        $res3 = $this->actingAs($this->user)->get(route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id, 'finger' => 'Jari Tengah Kanan']));
        $res3->assertStatus(200);
        $res3->assertSee('value="Jari Tengah Kanan" data-index="3"', false);
        $res3->assertSee('value="3"', false);

        // 4. Telunjuk Kiri
        $res4 = $this->actingAs($this->user)->get(route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id, 'finger' => 'Telunjuk Kiri']));
        $res4->assertStatus(200);
        $res4->assertSee('value="Telunjuk Kiri" data-index="7"', false);
        $res4->assertSee('value="7"', false);
    }

    public function test_profile_rekam_buttons_contain_specific_finger_parameters(): void
    {
        $student = Student::create([
            'nis' => '1003',
            'name' => 'Citra',
            'gender' => 'P',
            'status' => 'active',
        ]);

        $res = $this->actingAs($this->user)->get(route('students.show', $student));
        $res->assertStatus(200);
        $res->assertSee(route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id, 'finger' => 'Jempol Kanan']));
        $res->assertSee(route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id, 'finger' => 'Telunjuk Kanan']));
        $res->assertSee(route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id, 'finger' => 'Jari Tengah Kanan']));
        $res->assertSee(route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id, 'finger' => 'Telunjuk Kiri']));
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

    /**
     * TEST: Verify specific finger_name choices are stored correctly.
     */
    public function test_enroll_stores_chosen_finger_name_accurately(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = Student::create([
            'nis' => '5001',
            'name' => 'Siti Aminah',
            'gender' => 'P',
            'status' => 'active',
        ]);

        $mockClient = $this->mock(\App\Services\Fingerprint\FingerprintClient::class);
        $mockClient->shouldReceive('enroll')->andReturn(
            \App\Services\Fingerprint\FingerprintResult::success(
                message: 'Perekaman sidik jari berhasil!',
                template: 'ENROLLED_TEMPLATE_BASE64_DATA'
            )
        );

        // 1. Telunjuk Kanan
        $res1 = $this->actingAs($admin)->post(route('fingerprint.enroll.store', ['type' => 'student', 'id' => $student->id]), [
            'finger_name' => 'Telunjuk Kanan',
            'finger_index' => 2,
        ]);
        $res1->assertSessionHasNoErrors();
        $this->assertDatabaseHas('fingerprints', [
            'person_id' => $student->id,
            'finger_name' => 'Telunjuk Kanan',
            'finger_index' => 2,
        ]);

        // 2. Jari Tengah Kanan
        $res2 = $this->actingAs($admin)->post(route('fingerprint.enroll.store', ['type' => 'student', 'id' => $student->id]), [
            'finger_name' => 'Jari Tengah Kanan',
            'finger_index' => 3,
        ]);
        $res2->assertSessionHasNoErrors();
        $this->assertDatabaseHas('fingerprints', [
            'person_id' => $student->id,
            'finger_name' => 'Jari Tengah Kanan',
            'finger_index' => 3,
        ]);

        // 3. Telunjuk Kiri
        $res3 = $this->actingAs($admin)->post(route('fingerprint.enroll.store', ['type' => 'student', 'id' => $student->id]), [
            'finger_name' => 'Telunjuk Kiri',
            'finger_index' => 7,
        ]);
        $res3->assertSessionHasNoErrors();
        $this->assertDatabaseHas('fingerprints', [
            'person_id' => $student->id,
            'finger_name' => 'Telunjuk Kiri',
            'finger_index' => 7,
        ]);

        // 4. Jempol Kanan
        $res4 = $this->actingAs($admin)->post(route('fingerprint.enroll.store', ['type' => 'student', 'id' => $student->id]), [
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
        ]);
        $res4->assertSessionHasNoErrors();
        $this->assertDatabaseHas('fingerprints', [
            'person_id' => $student->id,
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
        ]);

        // Profile view shows all chosen fingers
        $profileRes = $this->actingAs($admin)->get(route('students.show', $student));
        $profileRes->assertStatus(200);
        $profileRes->assertSee('Telunjuk Kanan');
        $profileRes->assertSee('Jari Tengah Kanan');
        $profileRes->assertSee('Telunjuk Kiri');
        $profileRes->assertSee('Jempol Kanan');
    }
}
