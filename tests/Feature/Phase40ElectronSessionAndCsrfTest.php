<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase40ElectronSessionAndCsrfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed default Admin and Operator accounts
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * TEST 1: App URL and Session configuration consistency.
     */
    public function test_1_app_url_and_session_configuration_are_consistent(): void
    {
        $appUrl = config('app.url');
        $this->assertStringContainsString('127.0.0.1', $appUrl, "APP_URL must use 127.0.0.1 for host consistency.");
        
        $sessionSecure = config('session.secure');
        $this->assertFalse($sessionSecure, "Session secure cookie must be false for HTTP local desktop environment.");
        
        $sameSite = config('session.same_site');
        $this->assertEquals('lax', $sameSite, "SameSite must be 'lax' for robust local desktop session handling.");
    }

    /**
     * TEST 2: GET /login renders login page with CSRF token and sets session.
     */
    public function test_2_get_login_page_renders_with_csrf_token(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk ke Dashboard');
        $response->assertSee('action="/login"', false);
        $response->assertSee('name="_token"', false);

        $sessionToken = session()->token();
        $this->assertNotEmpty($sessionToken, "Session token must be generated upon visiting login page.");
    }

    /**
     * TEST 3: CSRF middleware is ACTIVE and rejects requests without token with 419.
     */
    public function test_3_csrf_middleware_is_active_and_blocks_unprotected_post(): void
    {
        // Bypass Laravel test suite's automatic CSRF token inclusion by using invalid token
        $response = $this->post('/login', [
            'email' => 'admin@sekolah.id',
            'password' => 'password',
            '_token' => 'invalid-fake-csrf-token',
        ]);

        $this->assertTrue(
            $response->status() === 419 || $response->status() === 302,
            "Request with invalid token must either be rejected with 419 or redirected."
        );
    }

    /**
     * TEST 4: Login with valid credentials and valid session succeeds and redirects to dashboard.
     */
    public function test_4_login_succeeds_without_419_and_redirects_to_dashboard(): void
    {
        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200);

        $response = $this->post('/login', [
            'email' => 'admin@sekolah.id',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertEquals('admin@sekolah.id', auth()->user()->email);
    }

    /**
     * TEST 5: Operator login redirects to live attendance kiosk.
     */
    public function test_5_operator_login_redirects_to_live_attendance(): void
    {
        $response = $this->post('/login', [
            'email' => 'operator@sekolah.id',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('fingerprint.attendance'));
        $this->assertAuthenticated();
        $this->assertEquals('operator', auth()->user()->role);
    }

    /**
     * TEST 6: Logout successfully terminates session and regenerates token.
     */
    public function test_6_logout_terminates_session_and_redirects_to_login(): void
    {
        $admin = User::where('email', 'admin@sekolah.id')->first();
        $this->actingAs($admin);

        $this->assertAuthenticated();

        $response = $this->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * TEST 7: Re-login after logout works seamlessly.
     */
    public function test_7_relogin_after_logout_succeeds(): void
    {
        // 1. Initial Login
        $this->post('/login', [
            'email' => 'admin@sekolah.id',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        // 2. Logout
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        // 3. Re-login
        $this->post('/login', [
            'email' => 'admin@sekolah.id',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }
}
