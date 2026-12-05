<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    /**
     * The student's own attendance record, so they can see how they're doing.
     */
    public function index(Request $request)
    {
        if (! Auth::guard('student')->check()) {
            return redirect()->route('login');
        }

        $studentId = Auth::guard('student')->id();
        $url = env('BACKEND_API_URL', 'http://localhost:8000/api');
        $loadFailed = false;
        $summary = null;
        $records = [];
        $courseSummaries = [];

        try {
            $response = $this->backendApi()->get("{$url}/attendance/student/{$studentId}");
            $loadFailed = $response->failed();
            $summary = $response->json('summary');
            $records = $response->json('data') ?? [];
            $courseSummaries = $response->json('courses') ?? [];
        } catch (\Throwable) {
            $loadFailed = true;
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => ! $loadFailed, 'summary' => $summary, 'courses' => $courseSummaries, 'data' => $records]);
        }

        $records = collect($records)->map(fn (array $record) => [
            ...$record,
            'date_label' => Carbon::parse($record['local_date'])->format('D, j M Y'),
            'time_label' => Carbon::parse($record['local_start'])->format('g:i A').' – '.Carbon::parse($record['local_end'])->format('g:i A'),
        ]);

        // Group sessions under their course (newest course activity first) so each course reads on its own.
        $courseSummaries = collect($courseSummaries)->keyBy('course_id');
        $courses = $records
            ->groupBy(fn (array $record) => $record['course_id'] ?? $record['course_title'])
            ->map(fn ($courseRecords, $key) => [
                'title' => $courseRecords->first()['course_title'],
                'summary' => $courseSummaries->get($key)['summary'] ?? null,
                'records' => $courseRecords->values(),
            ])
            ->values();

        return view('attendance', ['summary' => $summary, 'courses' => $courses, 'loadFailed' => $loadFailed]);
    }
}
