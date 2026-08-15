<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_can_view_teacher_index(): void
    {
        Teacher::create([
            'nip' => '198501012010011001',
            'name' => 'Drs. Hendra Wijaya',
            'gender' => 'L',
            'phone' => '08134567890',
            'address' => 'Jl. Pahlawan No. 5',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->get(route('teachers.index'));

        $response->assertStatus(200);
        $response->assertSee('Drs. Hendra Wijaya');
    }

    public function test_can_create_teacher(): void
    {
        $response = $this->actingAs($this->user)->post(route('teachers.store'), [
            'nip' => '199002022015022002',
            'name' => 'Dewi Sartika, S.Pd',
            'gender' => 'P',
            'phone' => '087712345678',
            'address' => 'Jl. Kartini No. 12',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('teachers', [
            'nip' => '199002022015022002',
            'name' => 'Dewi Sartika, S.Pd',
        ]);

        $teacher = Teacher::where('nip', '199002022015022002')->first();
        $response->assertRedirect(route('teachers.show', $teacher));
    }

    public function test_can_update_teacher(): void
    {
        $teacher = Teacher::create([
            'nip' => '199203032018031003',
            'name' => 'Rahmat Hidayat, M.Kom',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->put(route('teachers.update', $teacher), [
            'nip' => '199203032018031003',
            'name' => 'Rahmat Hidayat, M.Kom Updated',
            'gender' => 'L',
            'status' => 'inactive',
        ]);

        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id,
            'name' => 'Rahmat Hidayat, M.Kom Updated',
            'status' => 'inactive',
        ]);

        $response->assertRedirect(route('teachers.show', $teacher));
    }

    public function test_can_delete_teacher(): void
    {
        $teacher = Teacher::create([
            'nip' => '199504042020042004',
            'name' => 'Nurul Huda, S.Si',
            'gender' => 'P',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->delete(route('teachers.destroy', $teacher));
        $response->assertRedirect(route('teachers.index'));

        $this->assertDatabaseMissing('teachers', [
            'id' => $teacher->id,
        ]);
    }
}
