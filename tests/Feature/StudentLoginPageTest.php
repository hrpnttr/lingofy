<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Test case: logging in on the student website, positive and negative cases.
 *
 * The student API is faked, so no real request leaves the test.
 */
class StudentLoginPageTest extends TestCase
{
    private const FAILED = 'Login failed. Please check your credentials and try again.';

    private array $student = [
        'id' => 7,
        'email' => 'budi@example.com',
        'full_name' => 'Budi Santoso',
        'phone' => '0812345678',
        'is_active' => true,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    public function test_login_page_loads(): void
    {
        $this->get('/login')->assertOk();
    }

    // ---- Positive cases ----

    public function test_student_logs_in_with_correct_credentials_and_lands_on_profile(): void
    {
        $this->fakeApi(loginStatus: 200, loginBody: ['user' => $this->student, 'accessToken' => 'jwt-token']);

        $this->post('/login', ['email' => 'budi@example.com', 'password' => 'Secret123'])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('backend_access_token', 'jwt-token');

        $this->assertTrue(Auth::guard('student')->check());
        $this->assertSame('budi@example.com', Auth::guard('student')->user()->email);
    }

    public function test_ajax_login_returns_the_profile_redirect(): void
    {
        $this->fakeApi(loginStatus: 200, loginBody: ['user' => $this->student, 'accessToken' => 'jwt-token']);

        $this->postJson('/login', ['email' => 'budi@example.com', 'password' => 'Secret123'])
            ->assertOk()
            ->assertJsonPath('redirect', route('profile'));
    }

    // ---- Negative cases ----

    public function test_wrong_password_shows_an_error_and_keeps_the_email(): void
    {
        $this->fakeApi(loginStatus: 401, loginBody: ['error' => 'Invalid email or password']);

        $this->from('/login')->post('/login', ['email' => 'budi@example.com', 'password' => 'WrongPass1'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['error' => self::FAILED])
            ->assertSessionHasInput('email', 'budi@example.com')
            ->assertSessionMissing('backend_access_token');

        $this->assertGuest('student');
    }

    public function test_unknown_email_shows_the_same_error(): void
    {
        $this->fakeApi(studentExists: false);

        $this->from('/login')->post('/login', ['email' => 'nobody@example.com', 'password' => 'Secret123'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['error' => self::FAILED]);

        $this->assertGuest('student');
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/students/login'));
    }

    public function test_ajax_login_with_wrong_password_returns_422(): void
    {
        $this->fakeApi(loginStatus: 401, loginBody: ['error' => 'Invalid email or password']);

        $this->postJson('/login', ['email' => 'budi@example.com', 'password' => 'WrongPass1'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.error.0', self::FAILED);
    }

    public function test_inactive_student_is_told_to_contact_their_teacher(): void
    {
        $this->fakeApi(loginStatus: 403, loginBody: ['error' => 'This account is inactive.', 'code' => 'account_inactive']);

        $this->from('/login')->post('/login', ['email' => 'budi@example.com', 'password' => 'Secret123'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['error' => 'Your account is inactive. Please contact your teacher to reactivate it.']);

        $this->assertGuest('student');
    }

    public function test_empty_fields_are_rejected_without_calling_the_api(): void
    {
        $this->from('/login')->post('/login', ['email' => '', 'password' => ''])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email', 'password']);

        Http::assertNothingSent();
    }

    public function test_invalid_email_format_is_rejected_without_calling_the_api(): void
    {
        $this->from('/login')->post('/login', ['email' => 'not-an-email', 'password' => 'Secret123'])
            ->assertSessionHasErrors(['email']);

        Http::assertNothingSent();
    }

    public function test_profile_requires_login(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));
    }

    private function fakeApi(bool $studentExists = true, int $loginStatus = 401, array $loginBody = []): void
    {
        Http::fake([
            '*/students/by-email' => $studentExists ? Http::response($this->student) : Http::response(['error' => 'Not found'], 404),
            '*/students/login' => Http::response($loginBody, $loginStatus),
            '*/students/*' => Http::response($this->student),
        ]);
    }
}
