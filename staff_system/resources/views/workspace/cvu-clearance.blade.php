@php
    $availability = request('tab') === 'availability';
    $statuses = App\Models\ServiceRequest::CLEARANCE_APPOINTMENT_STATUSES;
    $pageUrl = url('/workspace/clearance');
@endphp
<div class="cvu-clearance cvu-record-list">
    <section class="cvu-stat-grid" aria-label="Clearance summary">
        @foreach($design['cards'] as $card)
            <div class="cvu-stat">
                <span class="cvu-stat-icon"><img src="/staff-assets/{{ $card['icon'] }}" alt=""></span>
                <div><strong>{{ $card['value'] }}</strong><span>{{ $card['label'] }}</span></div>
            </div>
        @endforeach
    </section>

    <nav class="cvu-clearance-tabs" aria-label="Clearance workspace">
        <a href="{{ $pageUrl }}" @unless($availability) aria-current="page" @endunless>Appointments</a>
        <a href="{{ $pageUrl }}?tab=availability" @if($availability) aria-current="page" @endif>Availability</a>
    </nav>

    @if($availability)
        @include('workspace.cvu-clearance-availability')
    @else
        <section class="cvu-panel cvu-clearance-panel" aria-labelledby="clearance-appointments-title">
            <h2 id="clearance-appointments-title"><img src="/staff-assets/21-1112.svg" alt=""> Appointment Request</h2>
            <div class="cvu-clearance-toolbar">
                <form class="cvu-record-filters" role="search" method="get" action="{{ $pageUrl }}" aria-label="Search clearance appointments">
                    @foreach(request()->only(['status','archive']) as $name => $value)
                        @if(is_scalar($value) && filled($value))<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
                    @endforeach
                    <div class="cvu-record-search">
                        <button type="submit" aria-label="Search"><img src="/staff-assets/21-1234.svg" alt=""></button>
                        <input type="search" name="search" maxlength="150" value="{{ request('search') }}" placeholder="Search student or ticket number…" aria-label="Student or ticket number">
                    </div>
                    <div class="cvu-clearance-filter-group">
                        <input type="date" name="appointment_date" value="{{ request('appointment_date') }}" data-submit-on-change aria-label="Appointment date">
                        @if(request()->filled('appointment_date'))
                            <a class="cvu-clearance-clear-date" href="{{ request()->fullUrlWithoutQuery(['appointment_date','review','transactions']) }}">Clear date</a>
                        @endif
                        <select name="appointment_status" data-submit-on-change aria-label="Appointment status">
                            <option value="">All Statuses</option>
                            @foreach($statuses as $status => $label)
                                <option value="{{ $status }}" @selected(request('appointment_status') === $status)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
                <button type="button" class="cvu-record-action" data-dialog="confirm-clearance" @disabled(!$canConfirmClearance)>Confirm All</button>
            </div>
            <div class="cvu-record-table" role="region" aria-labelledby="clearance-appointments-title" tabindex="0">
                <table>
                    <thead><tr><th scope="col">Student</th><th scope="col">Ticket</th><th scope="col">Time</th><th scope="col">Appointment</th><th scope="col">Action</th></tr></thead>
                    <tbody>
                        @forelse($requests as $item)
                            @php
                                $status = $item->clearanceAppointmentStatus();
                                $time = $item->details['schedule'] ?? '';
                                $date = $item->details['appointment_date'] ?? '';
                                $timeLabel = preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $time) ? Carbon\Carbon::createFromFormat('!H:i',$time)->format('g:i A') : $time;
                            @endphp
                            <tr>
                                <td><strong>{{ $item->details['applicant']['name'] ?? $item->user->name }}</strong></td>
                                <td>{{ $item->ticket }}</td>
                                <td>{{ $timeLabel ?: '—' }}@if(filled($date) && !request()->filled('appointment_date'))<small>{{ $date }}</small>@endif</td>
                                <td><span class="cvu-clearance-status is-{{ $status }}">{{ $statuses[$status] }}</span></td>
                                <td><a class="cvu-record-action" href="{{ request()->fullUrlWithQuery(['review'=>$item->id]) }}">{{ in_array($status,['completed','cancelled','rejected'],true) ? 'View' : 'Review' }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="cvu-record-empty">No clearance appointments match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($requests->hasPages())
                <div class="cvu-record-footer">
                    <nav aria-label="Appointment pages">
                        @if($requests->previousPageUrl())<a href="{{ $requests->previousPageUrl() }}">Previous</a>@endif
                        <span aria-current="page">Page {{ $requests->currentPage() }} of {{ $requests->lastPage() }}</span>
                        @if($requests->nextPageUrl())<a href="{{ $requests->nextPageUrl() }}">Next</a>@endif
                    </nav>
                </div>
            @endif
        </section>
    @endif
</div>

@if($canConfirmClearance)
    @push('dialogs')
        <dialog id="confirm-clearance" class="cvu-seminar-form-dialog cvu-seminar-manage-secondary" aria-labelledby="confirm-clearance-title">
            <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
            <h2 id="confirm-clearance-title" tabindex="-1" autofocus>Confirm Pending Appointments?</h2>
            <p>{{ $availability ? 'This confirms future pending appointments on '.$clearanceAvailability['day']->format('F j, Y').' that match your search.' : 'This confirms future pending appointments that match the current filters, including appointments on other pages.' }}</p>
            <form method="post" action="{{ route('staff.clearance.confirm') }}">
                @csrf
                @if($availability)
                    <input type="hidden" name="tab" value="availability">
                    <input type="hidden" name="appointment_date" value="{{ $clearanceAvailability['day']->toDateString() }}">
                @endif
                @foreach(request()->only($availability ? ['search','appointment_status','status'] : ['search','appointment_date','appointment_status','status']) as $name => $value)
                    @if(is_scalar($value) && filled($value))<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
                @endforeach
                <div class="cvu-seminar-form-actions">
                    <button type="button" class="outline" data-close>Back</button>
                    <button type="submit">Confirm Appointments</button>
                </div>
            </form>
        </dialog>
    @endpush
@endif
