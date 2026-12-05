<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        if (! Auth::guard('student')->check()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            return redirect()->route('login');
        }

        $studentId = Auth::guard('student')->id();
        $loadFailed = false;

        try {
            $response = $this->backendApi()->get($this->backendUrl()."/class-sessions/student/{$studentId}");
            $loadFailed = $response->failed();
            $sessions = $response->successful() ? ($response->json('data') ?? []) : [];
        } catch (\Throwable) {
            $loadFailed = true;
            $sessions = [];
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => ! $loadFailed, 'data' => $sessions]);
        }

        $days = collect($sessions)
            ->sortBy([['local_date', 'asc'], ['starts_at', 'asc']])
            ->groupBy('local_date')
            ->map(fn ($daySessions, $date) => [
                'label' => Carbon::parse($date)->format('l, j F Y'),
                'is_today' => $date === Carbon::now($daySessions->first()['timezone'] ?? 'UTC')->toDateString(),
                'sessions' => $daySessions->map(fn (array $session) => [
                    ...$session,
                    'time_label' => Carbon::parse($session['local_start'])->format('g:i A').' – '.Carbon::parse($session['local_end'])->format('g:i A'),
                ])->all(),
            ]);

        return view('schedule', ['days' => $days, 'loadFailed' => $loadFailed]);
    }

    /**
     * Send (or update) an excuse for a session the student can't attend.
     */
    public function sendExcuse(Request $request, int $sessionId): RedirectResponse
    {
        if (! Auth::guard('student')->check()) {
            return redirect()->route('login');
        }

        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']], [
            'reason.required' => 'Tell your teacher why you can’t attend.',
        ]);

        return $this->excuseResult(
            fn () => $this->backendApi()->post($this->backendUrl()."/class-sessions/{$sessionId}/excuses", [
                'studentId' => Auth::guard('student')->id(),
                'reason' => $data['reason'],
            ]),
            'Your excuse was sent to your teacher.',
            $sessionId,
        );
    }

    public function withdrawExcuse(int $sessionId): RedirectResponse
    {
        if (! Auth::guard('student')->check()) {
            return redirect()->route('login');
        }

        return $this->excuseResult(
            fn () => $this->backendApi()->delete($this->backendUrl()."/class-sessions/{$sessionId}/excuses", [
                'studentId' => Auth::guard('student')->id(),
            ]),
            'Your excuse was withdrawn.',
            $sessionId,
        );
    }

    private function excuseResult(callable $send, string $successMessage, int $sessionId): RedirectResponse
    {
        try {
            $response = $send();
        } catch (\Throwable) {
            return redirect()->to(route('schedule')."#session-{$sessionId}")->withErrors(['excuse' => 'We couldn’t reach the server. Please try again.']);
        }

        if ($response->failed()) {
            return redirect()->to(route('schedule')."#session-{$sessionId}")
                ->withErrors(['excuse' => $response->json('message') ?? 'Your excuse could not be saved. Please try again.']);
        }

        return redirect()->to(route('schedule')."#session-{$sessionId}")->with('success', $successMessage);
    }

    private function backendUrl(): string
    {
        return env('BACKEND_API_URL', 'http://localhost:8000/api');
    }
}
