@php
    $earned = $a?->status === 'approved';
    $points = $earned ? $eventPoints->get('attendance:'.$a->id) : $event->points;
    $badge = $earned ? $a->awarded_badge : ($event->metadata['participation_badge'] ?? null);
@endphp
@if($points !== null || filled($badge))
    <p class="button-row" aria-label="{{ $earned ? 'Earned rewards' : 'Participation rewards' }}">
        @if($points !== null)
            <span class="badge {{ $earned ? 'approved' : '' }}">{{ $earned ? 'Earned' : 'Earn' }} {{ number_format($points) }} EXP</span>
        @endif
        @if(filled($badge))
            <span class="badge {{ $earned ? 'approved' : '' }}">{{ $earned ? 'Badge earned' : 'Participation badge' }} · {{ $badge }}</span>
        @endif
    </p>
@endif
