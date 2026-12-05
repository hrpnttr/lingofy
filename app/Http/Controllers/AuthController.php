<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('student')->check()) {
            return redirect()->route('profile');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::guard('student')->attempt($credentials)) {
            $request->session()->regenerate();
            if ($request->wantsJson()) {
                return response()->json(['redirect' => route('profile')]);
            }

            return redirect()->route('profile');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'errors' => ['error' => ['Login failed. Please check your credentials and try again.']],
            ], 422);
        }

        return back()->withErrors([
            'error' => 'Login failed. Please check your credentials and try again.',
        ])->withInput($request->only('email'));
    }

    public function showRegisterForm()
    {
        if (Auth::guard('student')->check()) {
            return redirect()->route('profile');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        $url = env('BACKEND_API_URL', 'http://localhost:8000/api');

        // Check if email already exists
        $check = $this->backendApi()->post("{$url}/students/by-email", ['email' => $data['email']]);
        if ($check->successful()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'errors' => ['email' => ['The email has already been taken.']],
                ], 422);
            }

            return back()->withErrors(['email' => 'The email has already been taken.'])->withInput();
        }

        $response = $this->backendApi()->post("{$url}/students", [
            'full_name' => $data['full_name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        if ($response->failed()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'errors' => ['error' => ['Registration failed. Please try again.']],
                ], 422);
            }

            return back()->withErrors(['error' => 'Registration failed. Please try again.'])->withInput();
        }

        $studentData = $response->json();
        $student = new Student;
        $student->forceFill($studentData);
        $student->exists = true;

        // Perform login to get token
        $loginRes = $this->backendApi()->post("{$url}/students/login", [
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        if ($loginRes->successful() && isset($loginRes->json()['accessToken'])) {
            session(['backend_access_token' => $loginRes->json()['accessToken']]);
        }

        Auth::guard('student')->login($student);
        $request->session()->regenerate();

        if ($request->wantsJson()) {
            return response()->json(['redirect' => route('profile')]);
        }

        return redirect()->route('profile');
    }

    public function logout(Request $request)
    {
        Auth::guard('student')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson()) {
            return response()->json(['redirect' => route('login')]);
        }

        return redirect()->route('login');
    }

    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $url = env('BACKEND_API_URL', 'http://localhost:8000/api');
        try {
            $sent = $this->backendApi()->post("{$url}/students/forgot-password", ['email' => $request->email])->successful();
        } catch (\Throwable) {
            $sent = false;
        }

        // The API answers the same whether or not the email has an account, so the page does too.
        if ($sent) {
            if ($request->wantsJson()) {
                return response()->json(['success' => true]);
            }

            return back()->with('success', true);
        }

        $message = 'We couldn\'t send the reset link right now. Please try again in a moment.';
        if ($request->wantsJson()) {
            return response()->json(['errors' => ['error' => [$message]]], 503);
        }

        return back()->withInput()->withErrors(['error' => $message]);
    }

    public function showResetPasswordForm(Request $request)
    {
        return view('auth.reset-password', ['token' => (string) $request->query('token', '')]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required|string|max:500',
            'password' => 'required|min:6|confirmed',
        ]);

        $url = env('BACKEND_API_URL', 'http://localhost:8000/api');
        try {
            $response = $this->backendApi()->post("{$url}/students/reset-password", [
                'token' => $request->token,
                'password' => $request->password,
            ]);
        } catch (\Throwable) {
            $response = null;
        }

        if ($response?->successful()) {
            if ($request->wantsJson()) {
                return response()->json(['redirect' => route('login'), 'status' => 'Password reset successfully!']);
            }

            return redirect()->route('login')->with('status', 'Password reset successfully!');
        }

        $message = $response?->status() === 422
            ? 'This reset link is invalid or has expired. Please request a new one.'
            : 'Your password couldn\'t be reset right now. Please try again in a moment.';

        if ($request->wantsJson()) {
            return response()->json(['errors' => ['token' => [$message]]], 422);
        }

        return back()->withErrors(['token' => $message]);
    }
}
