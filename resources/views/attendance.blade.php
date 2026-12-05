@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto py-12 px-6">
    <div class="text-[#1F2937] text-center mb-10">
        <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">My Attendance</h1>
        <p class="text-gray-500 mt-1.5 font-medium">Your attendance in live sessions, for your own evaluation.</p>
    </div>

    @if ($loadFailed)
        <div class="max-w-xl mx-auto mb-8 rounded-xl border border-red-100 bg-red-50 px-5 py-4 text-sm font-medium text-red-700">
            Your attendance couldn't be loaded right now. Please refresh the page in a moment.
        </div>
    @endif

    @if ($summary && ($summary['total'] ?? 0) > 0)
        @php $rate = $summary['rate']; @endphp
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
            <div class="col-span-2 md:col-span-1 rounded-2xl border border-gray-150 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Attendance rate</p>
                <p class="mt-2 text-3xl font-extrabold {{ $rate === null ? 'text-gray-400' : ($rate >= 80 ? 'text-green-600' : ($rate >= 60 ? 'text-amber-600' : 'text-red-600')) }}">{{ $rate === null ? '—' : $rate.'%' }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ $summary['attended'] }} of {{ $summary['counted'] }} counted sessions</p>
            </div>
            <div class="rounded-2xl border border-gray-150 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Present</p>
                <p class="mt-2 text-2xl font-extrabold text-gray-900">{{ $summary['present'] }}</p>
                <p class="mt-1 text-xs text-gray-500">+ {{ $summary['late'] }} late</p>
            </div>
            <div class="rounded-2xl border border-gray-150 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Absent</p>
                <p class="mt-2 text-2xl font-extrabold text-gray-900">{{ $summary['absent'] }}</p>
                <p class="mt-1 text-xs text-gray-500">+ {{ $summary['excused_rejected'] }} excuse{{ $summary['excused_rejected'] === 1 ? '' : 's' }} not accepted</p>
            </div>
            <div class="rounded-2xl border border-gray-150 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Excused</p>
                <p class="mt-2 text-2xl font-extrabold text-gray-900">{{ $summary['excused_accepted'] }}</p>
                <p class="mt-1 text-xs text-gray-500">+ {{ $summary['excused_pending'] }} waiting for review</p>
            </div>
        </div>
        <p class="mb-10 text-xs text-gray-500">Present and late count as attended. Absences and excuses that weren't accepted lower your rate. Accepted excuses, and excuses still waiting for review, don't count either way.</p>

        <div class="space-y-8">
        @foreach ($courses as $course)
            @php
                $courseSummary = $course['summary'];
                $courseRate = $courseSummary['rate'] ?? null;
            @endphp
            <section class="rounded-2xl border border-gray-150 bg-white shadow-sm overflow-hidden" aria-label="{{ $course['title'] }}">
            <div class="flex flex-col gap-1 border-b border-gray-100 bg-gray-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-extrabold text-gray-900">{{ $course['title'] }}</h2>
                    <p class="text-xs text-gray-500">{{ count($course['records']) }} session{{ count($course['records']) === 1 ? '' : 's' }} recorded</p>
                </div>
                @if ($courseSummary)
                    <div class="sm:text-right">
                        <p class="text-xl font-extrabold {{ $courseRate === null ? 'text-gray-400' : ($courseRate >= 80 ? 'text-green-600' : ($courseRate >= 60 ? 'text-amber-600' : 'text-red-600')) }}">{{ $courseRate === null ? '—' : $courseRate.'%' }}</p>
                        <p class="text-xs text-gray-500">{{ $courseSummary['attended'] }} of {{ $courseSummary['counted'] }} counted sessions</p>
                    </div>
                @endif
            </div>
            <ul class="divide-y divide-gray-100">
                @foreach ($course['records'] as $record)
                    @php
                        $excuse = $record['excuse'];
                        $badge = match ($record['status']) {
                        'present' => ['Present', 'bg-green-50 text-green-700 border-green-100'],
                        'late' => ['Late', 'bg-amber-50 text-amber-700 border-amber-100'],
                        'absent' => ['Absent', 'bg-red-50 text-red-700 border-red-100'],
                        default => match ($excuse['status'] ?? 'pending') {
                            'accepted' => ['Excused · accepted', 'bg-blue-50 text-blue-700 border-blue-100'],
                            'rejected' => ['Excused · not accepted', 'bg-red-50 text-red-700 border-red-100'],
                            default => ['Excused · in review', 'bg-gray-50 text-gray-600 border-gray-200'],
                        },
                        };
                    @endphp
                    <li class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="font-bold text-gray-900">{{ $record['class_name'] }}</p>
                            <p class="text-sm text-gray-500">{{ $record['date_label'] }}, {{ $record['time_label'] }} ({{ $record['timezone'] }})</p>
                            @if (filled($record['note']))
                                <p class="mt-1 text-sm text-gray-600">Teacher's note: {{ $record['note'] }}</p>
                            @endif
                            @if ($excuse)
                                <p class="mt-1 text-sm text-gray-600">Excuse: “{{ $excuse['reason'] }}”@if (filled($excuse['review_note'])) · {{ $excuse['review_note'] }}@endif</p>
                            @endif
                        </div>
                        <span class="shrink-0 self-start rounded-lg border px-2.5 py-1 text-xs font-bold uppercase tracking-wider {{ $badge[1] }}">{{ $badge[0] }}</span>
                    </li>
                @endforeach
            </ul>
            </section>
        @endforeach
        </div>
    @elseif (! $loadFailed)
        <div class="max-w-xl mx-auto rounded-2xl border border-dashed border-gray-200 bg-white px-6 py-12 text-center">
            <h2 class="text-lg font-bold text-gray-900">No attendance recorded yet</h2>
            <p class="mt-2 text-sm text-gray-500">Once your teachers take attendance in your live sessions, your record will appear here.</p>
            <a href="{{ route('schedule') }}" class="mt-5 inline-flex items-center gap-1 text-sm font-bold text-blue-600 hover:text-blue-700">See my schedule &rarr;</a>
        </div>
    @endif
</div>
@endsection
