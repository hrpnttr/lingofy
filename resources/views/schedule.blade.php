@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto py-12 px-6">
    <div class="text-[#1F2937] text-center mb-12">
        <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">Class Schedule</h1>
        <p class="text-gray-500 mt-1.5 font-medium">Upcoming live video sessions for the classes you're enrolled in. Can't make it? Send your teacher an excuse.</p>
        <a href="{{ route('attendance') }}" class="mt-3 inline-flex items-center gap-1 text-sm font-bold text-blue-600 hover:text-blue-700">View my attendance &rarr;</a>
    </div>

    @if (session('success'))
        <div class="max-w-xl mx-auto mb-8 rounded-xl border border-green-100 bg-green-50 px-5 py-4 text-sm font-medium text-green-700" role="status">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="max-w-xl mx-auto mb-8 rounded-xl border border-red-100 bg-red-50 px-5 py-4 text-sm font-medium text-red-700" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    @if ($loadFailed)
        <div class="max-w-xl mx-auto mb-8 rounded-xl border border-red-100 bg-red-50 px-5 py-4 text-sm font-medium text-red-700">
            Your schedule couldn't be loaded right now. Please refresh the page in a moment.
        </div>
    @endif

    @forelse ($days as $day)
        <section class="mb-10">
            <h2 class="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-gray-500">
                {{ $day['label'] }}
                @if ($day['is_today'])
                    <span class="rounded-md bg-blue-50 px-2 py-0.5 text-xs font-bold normal-case tracking-normal text-blue-700">Today</span>
                @endif
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                @foreach ($day['sessions'] as $session)
                    @php($isCancelled = $session['status'] === 'cancelled')
                    <div id="session-{{ $session['id'] }}" class="group scroll-mt-28 bg-white border border-gray-150 p-6 rounded-2xl shadow-sm transition-all duration-300 relative overflow-hidden flex flex-col justify-between {{ $isCancelled ? 'opacity-80' : 'hover:shadow-xl hover:-translate-y-0.5' }}">
                        <div class="absolute top-0 left-0 w-full h-1 {{ $isCancelled ? 'bg-gray-300' : 'bg-gradient-to-r from-blue-500 to-indigo-500' }}"></div>
                        <div>
                            <div class="flex justify-between items-start gap-4">
                                <div>
                                    <h3 class="text-xl font-bold transition-colors {{ $isCancelled ? 'text-gray-400 line-through' : 'text-gray-900 group-hover:text-blue-600' }}">
                                        {{ $session['class_name'] }}
                                    </h3>
                                    <p class="mt-1 text-sm text-gray-500">{{ $session['course_title'] }}</p>
                                </div>
                                @if ($isCancelled)
                                    <span class="shrink-0 px-2.5 py-1 text-xs font-bold rounded-lg bg-red-50 text-red-700 border border-red-100 uppercase tracking-wider">cancelled</span>
                                @elseif ($session['status'] === 'ended')
                                    <span class="shrink-0 px-2.5 py-1 text-xs font-bold rounded-lg bg-gray-50 text-gray-600 border border-gray-200 uppercase tracking-wider">ended</span>
                                @elseif ($session['status'] === 'ongoing')
                                    <span class="shrink-0 px-2.5 py-1 text-xs font-bold rounded-lg bg-green-50 text-green-700 border border-green-100 uppercase tracking-wider">live now</span>
                                @else
                                    <span class="shrink-0 px-2.5 py-1 text-xs font-bold rounded-lg bg-blue-50 text-blue-700 border border-blue-100 uppercase tracking-wider">upcoming</span>
                                @endif
                            </div>

                            <div class="mt-6 space-y-2">
                                <div class="flex items-center gap-2 text-sm text-gray-600">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                    <span class="font-medium">{{ $session['time_label'] }}</span>
                                    <span class="text-gray-400">({{ $session['timezone'] }})</span>
                                </div>
                                <div class="flex items-center gap-2 text-sm text-gray-600">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                    <span>Instructor: <span class="font-medium text-gray-800">{{ $session['instructor_name'] ?? 'To be announced' }}</span></span>
                                </div>
                                @if ($isCancelled && filled($session['cancel_reason']))
                                    <p class="mt-3 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-600">{{ $session['cancel_reason'] }}</p>
                                @endif
                            </div>
                        </div>

                        @php($excuse = $session['my_excuse'] ?? null)
                        @if ($excuse)
                            @php($excuseTone = ['accepted' => 'border-green-100 bg-green-50 text-green-800', 'rejected' => 'border-red-100 bg-red-50 text-red-800'][$excuse['status']] ?? 'border-amber-100 bg-amber-50 text-amber-800')
                            <div class="mt-5 rounded-xl border px-4 py-3 text-sm {{ $excuseTone }}">
                                <p class="font-bold">
                                    @if ($excuse['status'] === 'accepted') Excuse accepted
                                    @elseif ($excuse['status'] === 'rejected') Excuse not accepted
                                    @else Excuse sent · waiting for your teacher
                                    @endif
                                    @if ($excuse['submitted_by_type'] === 'staff')<span class="font-medium"> (recorded by your teacher)</span>@endif
                                </p>
                                <p class="mt-1">“{{ $excuse['reason'] }}”</p>
                                @if (filled($excuse['review_note']))
                                    <p class="mt-1 font-medium">Teacher's note: {{ $excuse['review_note'] }}</p>
                                @endif
                            </div>
                        @endif

                        <div class="mt-6 pt-5 border-t border-gray-50 text-left">
                            @if ($isCancelled)
                                <span class="text-sm font-medium text-gray-400">This session won't take place.</span>
                            @elseif ($session['status'] === 'ended')
                                <span class="text-sm font-medium text-gray-400">This session has ended. Your teacher hasn't taken attendance yet.</span>
                            @elseif (filled($session['meeting_url']))
                                <a
                                    href="{{ $session['meeting_url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 text-sm font-bold text-blue-600 hover:text-blue-700"
                                >
                                    Join Class &rarr;
                                </a>
                            @else
                                <span class="text-sm font-medium text-gray-400">The meeting link will be shared before class.</span>
                            @endif

                            @if ($session['can_send_excuse'] ?? false)
                                <details class="mt-4 group/excuse" @if (old('session_id') == $session['id'] && $errors->has('reason')) open @endif>
                                    <summary class="cursor-pointer list-none text-sm font-bold text-gray-600 hover:text-blue-600">
                                        {{ $excuse ? 'Change my excuse' : 'Can’t attend? Send an excuse' }}
                                    </summary>
                                    <form method="POST" action="{{ route('schedule.excuse', ['sessionId' => $session['id']]) }}" class="mt-3 space-y-3">
                                        @csrf
                                        <input type="hidden" name="session_id" value="{{ $session['id'] }}">
                                        <label class="block text-sm font-medium text-gray-700" for="excuse-{{ $session['id'] }}">Reason</label>
                                        <textarea id="excuse-{{ $session['id'] }}" name="reason" rows="3" maxlength="1000" required
                                            class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                                            placeholder="e.g. I have a doctor's appointment at that time.">{{ old('session_id') == $session['id'] ? old('reason') : ($excuse['reason'] ?? '') }}</textarea>
                                        @if (old('session_id') == $session['id'] && $errors->has('reason'))
                                            <p class="text-sm font-medium text-red-600">{{ $errors->first('reason') }}</p>
                                        @endif
                                        <p class="text-xs text-gray-500">Your teacher decides whether to accept it. An accepted excuse doesn't lower your attendance rate.</p>
                                        <button type="submit" class="h-10 rounded-lg bg-blue-600 px-4 text-sm font-bold text-white hover:bg-blue-700">{{ $excuse ? 'Update excuse' : 'Send excuse' }}</button>
                                    </form>
                                </details>
                            @endif
                            @if ($excuse['can_withdraw'] ?? false)
                                <form method="POST" action="{{ route('schedule.excuse.withdraw', ['sessionId' => $session['id']]) }}" class="mt-3" onsubmit="return confirm('Withdraw your excuse for this session?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-bold text-red-600 hover:text-red-700">Withdraw excuse</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        @unless ($loadFailed)
            <div class="max-w-xl mx-auto rounded-2xl border border-dashed border-gray-200 bg-white px-6 py-12 text-center">
                <h2 class="text-lg font-bold text-gray-900">No live sessions scheduled</h2>
                <p class="mt-2 text-sm text-gray-500">When your teachers schedule sessions for your classes, they'll appear here.</p>
                <a href="{{ route('my-courses') }}" class="mt-5 inline-flex items-center gap-1 text-sm font-bold text-blue-600 hover:text-blue-700">Go to My courses &rarr;</a>
            </div>
        @endunless
    @endforelse
</div>
@endsection
