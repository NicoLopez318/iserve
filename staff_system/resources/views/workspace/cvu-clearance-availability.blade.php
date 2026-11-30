@php
    $day = $clearanceAvailability['day'];
    $daySlots = $clearanceAvailability['slots'];
    $slotDialog = fn($key) => 'availability-'.str_replace([' ',':'],'-',$key);
    $timeLabel = static function ($time) {
        $timestamp = strtotime($time);
        return $timestamp === false ? '—' : date('g:i A', $timestamp);
    };
    $dayUrl = fn($date) => url()->query('/workspace/clearance', [
        'tab'=>'availability','appointment_date'=>$date,'search'=>request('search'),
    ]);
@endphp
<section class="cvu-panel cvu-clearance-panel cvu-availability-panel" aria-labelledby="clearance-availability-title">
    <div class="cvu-availability-header">
        <div>
            <h2 id="clearance-availability-title">Slots for {{ $day->format('F j, Y') }}</h2>
            <span class="cvu-clearance-status is-confirmed">{{ $clearanceAvailability['available'] }} available</span>
        </div>
        <nav class="cvu-availability-days" aria-label="Browse availability by date">
            <a href="{{ $dayUrl($day->subDay()->toDateString()) }}"><span aria-hidden="true">←</span> Previous Day</a>
            <a href="{{ $dayUrl(today()->toDateString()) }}">Today</a>
            <a href="{{ $dayUrl($day->addDay()->toDateString()) }}">Next Day <span aria-hidden="true">→</span></a>
        </nav>
        <button type="button" class="cvu-record-action cvu-community-outline" data-dialog="availability">Add Available Date</button>
    </div>

    <div class="cvu-availability-toolbar">
        <form class="cvu-record-filters" role="search" method="get" action="{{ $pageUrl }}" aria-label="Search booked slots">
            <input type="hidden" name="tab" value="availability">
            <div class="cvu-record-search">
                <button type="submit" aria-label="Search"><img src="/staff-assets/21-1234.svg" alt=""></button>
                <input type="search" name="search" maxlength="150" value="{{ request('search') }}" placeholder="Search student or ticket number…" aria-label="Student or ticket number">
            </div>
            <div class="cvu-clearance-filter-group">
                <input type="date" name="appointment_date" value="{{ $day->toDateString() }}" data-submit-on-change aria-label="Availability date">
            </div>
            @if(request()->filled('search'))
                <a class="cvu-clearance-clear-date" href="{{ url()->query('/workspace/clearance',['tab'=>'availability','appointment_date'=>$day->toDateString()]) }}">Clear search</a>
            @endif
        </form>
        <button type="button" class="cvu-record-action" data-dialog="confirm-clearance" @disabled(!$canConfirmClearance)>Confirm All</button>
    </div>

    <div class="cvu-record-table" role="region" aria-labelledby="clearance-availability-title" tabindex="0">
        <table>
            <thead><tr><th scope="col">Time</th><th scope="col">Booked</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @forelse($daySlots as $key => $slot)
                    <tr>
                        <td><strong>{{ $timeLabel($slot['start']) }} – {{ $timeLabel($slot['end']) }}</strong></td>
                        <td>{{ $slot['booked'] }}</td>
                        <td><span class="cvu-clearance-status is-{{ strtolower($slot['status']) }}">{{ $slot['status'] }}</span></td>
                        <td><button type="button" class="cvu-record-action" data-dialog="{{ $slotDialog($key) }}" @disabled($day->lt(today()))>Edit</button></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="cvu-record-empty">{{ request()->filled('search') ? 'No booked slots match this search.' : 'No appointment slots configured for this day.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="cvu-availability-footer">
        <button type="button" class="cvu-review-action" data-dialog="close-clearance-day" @disabled(!$clearanceAvailability['canClose'])>Close Day to New Bookings</button>
    </div>
</section>

@push('dialogs')
    @include('workspace.cvu-clearance-slot',['dialogId'=>'availability','slot'=>null,'day'=>$day])
    @unless($day->lt(today()))
        @foreach($daySlots as $key => $slot)
            @include('workspace.cvu-clearance-slot',['dialogId'=>$slotDialog($key),'slotKey'=>$key,'slot'=>$slot,'day'=>$day])
        @endforeach
    @endunless
    @if($clearanceAvailability['canClose'])
        <dialog id="close-clearance-day" class="cvu-seminar-form-dialog cvu-seminar-manage-secondary" aria-labelledby="close-clearance-day-title">
            <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
            <h2 id="close-clearance-day-title" tabindex="-1" autofocus>Close Day to New Bookings?</h2>
            <p>This closes the slots on {{ $day->format('F j, Y') }}. Existing appointments stay booked.</p>
            <form method="post" action="{{ route('staff.clearance.close-day') }}">
                @csrf
                <input type="hidden" name="appointment_date" value="{{ $day->toDateString() }}">
                <div class="cvu-seminar-form-actions">
                    <button type="button" class="outline" data-close>Back</button>
                    <button type="submit">Close Day</button>
                </div>
            </form>
        </dialog>
    @endif
@endpush
