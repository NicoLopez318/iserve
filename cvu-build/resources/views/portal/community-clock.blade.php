@php
    $sessions = $attendances->where('assignment_id', $assignment->id);
    $todaySession = $sessions->first(fn ($entry) => $entry->time_in?->isToday());
    $openSession = $openServiceSession?->assignment_id === $assignment->id ? $openServiceSession : null;
    $displaySession = $openSession ?? $todaySession;
@endphp
@if($openServiceSession && !$openSession)
    <p class="notice"><a href="{{ url('/portal/values/community-service').'?assignment='.$openServiceSession->assignment_id }}">Return to your open duty session</a> to record Time Out.</p>
@endif
<div class="two-columns">
    @foreach (['in' => 'Time In', 'out' => 'Time Out'] as $action => $label)
        @php
            $reason = match (true) {
                $assignment->status !== 'active' => 'This community service assignment is closed.',
                $action === 'in' && $openSession !== null => 'Time In is already recorded. Use Time Out to close the session.',
                $action === 'in' && $openServiceSession !== null => 'Another violation has an open duty session.',
                $action === 'in' && $todaySession !== null => 'You have already completed today’s session.',
                $action === 'out' && $openSession === null => $todaySession
                    ? 'Time Out is already recorded for today.'
                    : 'Record Time In first.',
                default => null,
            };
        @endphp
        <section class="panel clock-card">
            <p>{{ ($displaySession?->time_in ?? now())->format('F j, Y') }}</p>
            <h2>{{ $displaySession?->{'time_'.$action}?->format('g:i A') ?? '— : —' }}</h2>
            @if ($reason)
                <button type="button" class="btn {{ $action === 'in' ? 'green' : 'red' }}" disabled>{{ $label }}</button>
                <p class="muted">{{ $reason }}</p>
            @else
                <form action="/community/clock" method="post" enctype="multipart/form-data" data-attendance-location data-watermark-submit
                      data-watermark-title="{{ $label }} - Community Service"
                      data-watermark-name="{{ auth()->user()->name }}"
                      data-watermark-student-id="{{ auth()->user()->student_id }}">
                    @csrf
                    <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">
                    <input type="hidden" name="action" value="{{ $action }}">
                    <p>Evidence photo <x-required-mark /></p>
                    <label class="camera-input">
                        <img src="{{ asset('design-assets/17121.svg') }}" alt="">
                        <span class="sr-only">Take or choose an evidence photo</span>
                        <input type="file" name="photo" accept="image/*" capture="user" required>
                    </label>
                    @include('portal.attendance-location')
                    <button type="submit" class="btn {{ $action === 'in' ? 'green' : 'red' }}">{{ $label }}</button>
                </form>
            @endif
            @if($displaySession?->{$action === 'in' ? 'check_in_location' : 'check_out_location'})
                <p class="muted">{{ $label }} location and photo submitted.</p>
            @endif
        </section>
    @endforeach
</div>
