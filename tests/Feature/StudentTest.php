<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_can_view_student_index(): void
    {
        Student::create([
            'nis' => '1001',
            'name' => 'Ahmad Santoso',
            'gender' => 'L',
            'phone' => '08123456789',
            'address' => 'Jl. Merdeka No. 1',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->get(route('students.index'));

        $response->assertStatus(200);
        $response->assertSee('Ahmad Santoso');
        $response->assertSee('1001');
    }

    public function test_can_create_student(): void
    {
        $response = $this->actingAs($this->user)->post(route('students.store'), [
            'nis' => '1002',
            'name' => 'Siti Nurhaliza',
            'gender' => 'P',
            'phone' => '08987654321',
            'address' => 'Jl. Sudirman No. 10',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('students', [
            'nis' => '1002',
            'name' => 'Siti Nurhaliza',
        ]);

        $student = Student::where('nis', '1002')->first();
        $response->assertRedirect(route('students.show', $student));
    }

    public function test_cannot_create_student_with_duplicate_nis(): void
    {
        Student::create([
            'nis' => '1001',
            'name' => 'Ahmad',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->post(route('students.store'), [
            'nis' => '1001',
            'name' => 'Budi',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors('nis');
    }

    public function test_can_update_student(): void
    {
        $student = Student::create([
            'nis' => '1003',
            'name' => 'Budi Pratama',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->put(route('students.update', $student), [
            'nis' => '1003',
            'name' => 'Budi Pratama Updated',
            'gender' => 'L',
            'status' => 'inactive',
        ]);

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'name' => 'Budi Pratama Updated',
            'status' => 'inactive',
        ]);

        $response->assertRedirect(route('students.show', $student));
    }

    public function test_can_delete_student(): void
    {
        $student = Student::create([
            'nis' => '1004',
            'name' => 'Dedi Mulyadi',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->delete(route('students.destroy', $student));

        $this->assertDatabaseMissing('students', [
            'id' => $student->id,
        ]);

        $response->assertRedirect(route('students.index'));
    }
}
