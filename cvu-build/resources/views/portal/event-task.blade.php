@php
    $statusLabel = match ($a->status) {
        'registered' => 'Joined · Time In and Time Out required',
        'in_progress' => 'Time In recorded · Time Out required',
        'awaiting_reflection' => 'Attendance recorded · Reflection required',
        'pending' => 'Reflection submitted · Awaiting verification',
        'approved' => 'Participation and task verified',
        'rejected' => 'Reflection returned for revision',
        default => Str::headline($a->status),
    };
@endphp
<p><span class="badge {{ $a->status }}">{{ $statusLabel }}</span></p>
@if($a->time_in && $a->time_out && in_array($a->status, ['awaiting_reflection','rejected'], true))
    <form method="post" action="/events/{{ $event->id }}">
        @csrf
        <input type="hidden" name="action" value="reflection">
        <input type="hidden" name="reflection_event" value="{{ $event->id }}">
        <label><span>Event task · Reflection <x-required-mark /></span><textarea name="reflection" minlength="30" maxlength="5000" rows="3" required>{{ (int) old('reflection_event') === $event->id ? old('reflection') : $a->reflection }}</textarea></label>
        <button class="btn orange">{{ $a->status === 'rejected' ? 'Resubmit Reflection' : 'Submit Reflection' }}</button>
    </form>
@elseif($a->reflection)
    <details><summary>View submitted reflection</summary><p class="pre-wrap">{{ $a->reflection }}</p></details>
@endif
@if($a->review_note)
    <p class="muted">Staff note: {{ $a->review_note }}</p>
@endif
