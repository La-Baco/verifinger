<?php

namespace Tests\Feature;

use App\Models\Fingerprint;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Fingerprint\FingerprintClient;
use App\Services\Fingerprint\FingerprintResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class FingerprintTimeoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    /**
     * Test Capture timeout is passed as 5s and handled cleanly.
     */
    public function test_capture_uses_5_seconds_timeout(): void
    {
        $mockClient = Mockery::mock(FingerprintClient::class);
        $mockClient->shouldReceive('capture')
            ->once()
            ->with(5)
            ->andReturn(FingerprintResult::failure('Waktu habis (timeout). Tidak ada sidik jari yang ditempelkan ke sensor.'));

        $this->app->instance(FingerprintClient::class, $mockClient);

        $response = $this->actingAs($this->admin)
            ->postJson(route('fingerprint.capture'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
            'message' => 'Waktu habis (timeout). Tidak ada sidik jari yang ditempelkan ke sensor.',
            'has_template' => false,
        ]);
    }

    /**
     * Test Identification uses 5s timeout.
     */
    public function test_identify_uses_5_seconds_timeout(): void
    {
        $class = SchoolClass::create([
            'name' => 'X RPL 1',
            'grade' => 'X',
            'academic_year' => '2025/2026',
            'status' => 'active',
        ]);

        $student = Student::create([
            'nis' => '1234',
            'name' => 'Budi Santoso',
            'class_id' => $class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        Fingerprint::create([
            'person_type' => Student::class,
            'person_id' => $student->id,
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'mock_template',
        ]);

        $mockClient = Mockery::mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')
            ->once()
            ->with(Mockery::type('array'), 5)
            ->andReturn(FingerprintResult::failure('Waktu habis (timeout). Tidak ada sidik jari yang ditempelkan.'));

        $this->app->instance(FingerprintClient::class, $mockClient);

        $response = $this->actingAs($this->admin)
            ->postJson(route('fingerprint.identify.process'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
            'message' => 'Waktu habis (timeout). Tidak ada sidik jari yang ditempelkan.',
        ]);
    }

    /**
     * Test Identification succeeds immediately when finger is scanned before timeout.
     */
    public function test_identify_succeeds_when_matched(): void
    {
        $class = SchoolClass::create([
            'name' => 'X RPL 1',
            'grade' => 'X',
            'academic_year' => '2025/2026',
            'status' => 'active',
        ]);

        $student = Student::create([
            'nis' => '1234',
            'name' => 'Budi Santoso',
            'class_id' => $class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        Fingerprint::create([
            'person_type' => Student::class,
            'person_id' => $student->id,
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'mock_template',
        ]);

        $mockClient = Mockery::mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')
            ->once()
            ->with(Mockery::type('array'), 5)
            ->andReturn(FingerprintResult::success(
                message: 'Identifikasi sidik jari berhasil!',
                matchedId: $student->id,
                matchedType: Student::class,
                score: 88,
                raw: ['finger_name' => 'Jempol Kanan']
            ));

        $this->app->instance(FingerprintClient::class, $mockClient);

        $response = $this->actingAs($this->admin)
            ->postJson(route('fingerprint.identify.process'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'person_name' => 'Budi Santoso',
            'score' => 88,
            'role' => 'Siswa',
        ]);
    }
}
