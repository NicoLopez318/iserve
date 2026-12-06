@php
    $time = $record->{'time_'.$side};
    $location = $record->{'check_'.$side.'_location'} ?? null;
    $coordinates = App\Support\AttendanceLocation::coordinates($location);
    $place = App\Support\AttendanceLocation::place($location, $place ?? null);
@endphp
<td>
    @if($time)
        <time datetime="{{ $time->toAtomString() }}">{{ $time->format('M j, Y g:i A') }}</time>
    @else
        &mdash;
    @endif
    @if($record->{'photo_'.$side})
        @php($preview = url('/staff/attendance/'.$record->id.'/evidence/'.$side).'?preview=1')
        <a class="attendance-photo" href="{{ $preview }}" target="_blank" rel="noopener" aria-label="Open Time {{ $side }} attendance photo">
            <img src="{{ $preview }}" alt="Time {{ $side }} attendance photo" width="96" height="72" loading="lazy">
            <span>View photo</span>
        </a>
    @endif
    @if($location && $record->event_id)
        <small class="attendance-location">
            <span class="muted">{{ $side === 'in' ? 'Check-in' : 'Check-out' }} location {{ $location['latitude'] ?? '—' }}, {{ $location['longitude'] ?? '—' }} (±{{ $location['accuracy_m'] ?? '?' }} m)</span>
            @if($coordinates)
                <strong>{{ $coordinates }}, {{ $place }}</strong>
            @endif
        </small>
    @endif
</td>
