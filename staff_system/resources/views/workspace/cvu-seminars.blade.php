@php
    $selected = $seminarOverview['selected'];
    $labels = $seminarOverview['labels'];
    $statuses = $seminarOverview['statuses'];
    $ongoing = !$selected || $statuses[$selected->id] === 'ongoing';
@endphp
<div class="cvu-seminars cvu-record-list">
    <section class="cvu-stat-grid" aria-label="Seminar summary">
        @foreach($design['cards'] as $card)
            <div class="cvu-stat">
                <span class="cvu-stat-icon"><img src="/staff-assets/{{ $card['icon'] }}" alt=""></span>
                <div><strong>{{ $card['value'] }}</strong><span>{{ $card['label'] }}</span></div>
            </div>
        @endforeach
    </section>

    <section class="cvu-panel cvu-seminar-schedule" aria-labelledby="seminar-schedule-title">
        <div class="cvu-record-toolbar">
            <h2 id="seminar-schedule-title"><img src="/staff-assets/21-1112.svg" alt=""> Seminar Schedule</h2>
            <div class="cvu-seminar-schedule-actions">
                <form method="get" action="{{ url('/workspace/seminars') }}" class="cvu-record-filters" role="search" aria-label="Seminar schedule">
                    @foreach(request()->only(['seminar','participant_search','course']) as $name => $value)
                        @if(filled($value))<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
                    @endforeach
                    <div class="cvu-record-search">
                        <button type="submit" aria-label="Search seminars"><img src="/staff-assets/21-1234.svg" alt=""></button>
                        <input type="search" name="seminar_search" maxlength="150" value="{{ request('seminar_search') }}" placeholder="Search seminars…" aria-label="Find seminars by name or venue">
                    </div>
                    <select name="seminar_status" data-submit-on-change aria-label="Seminar status">
                        <option value="">All Statuses</option>
                        @foreach($labels as $status => $label)
                            <option value="{{ $status }}" @selected(request('seminar_status') === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
                <button type="button" class="cvu-record-action" data-dialog="create-event"><span aria-hidden="true">＋</span> Create Seminar</button>
            </div>
        </div>
        <div class="cvu-record-table" role="region" aria-labelledby="seminar-schedule-title" tabindex="0">
            <table>
                <thead><tr><th scope="col">Seminar</th><th scope="col">Schedule</th><th scope="col">Registered</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @forelse($seminarOverview['schedule'] as $seminar)
                        @php($status = $statuses[$seminar->id])
                        <tr id="event-{{ $seminar->id }}-entry">
                            <td><strong><a href="{{ request()->fullUrlWithQuery(['seminar'=>$seminar->id,'course'=>null,'participant_search'=>null]) }}#event-{{ $seminar->id }}-attendance">{{ $seminar->title }}</a></strong><small>{{ $seminar->venue }}</small></td>
                            <td>
                                <time datetime="{{ $seminar->starts_at->toAtomString() }}">{{ $seminar->starts_at->format('M j, Y') }}</time>
                                @unless($seminar->starts_at->isSameDay($seminar->ends_at))
                                    – <time datetime="{{ $seminar->ends_at->toAtomString() }}">{{ $seminar->ends_at->format('M j, Y') }}</time>
                                @endunless
                            </td>
                            <td>{{ number_format($seminar->attendances_count) }} / {{ number_format($seminar->capacity) }}</td>
                            <td><span class="cvu-seminar-status is-{{ $status }}">{{ $labels[$status] ?? Str::headline($status) }}</span></td>
                            <td><button type="button" class="cvu-record-action" data-dialog="event-{{ $seminar->id }}" aria-label="{{ $status === 'draft' ? 'Edit' : 'Manage' }} {{ $seminar->title }}">{{ $status === 'draft' ? 'Edit' : 'Manage' }}</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="cvu-record-empty">No seminars match this view.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="cvu-panel cvu-seminar-attendance" id="{{ $selected ? 'event-'.$selected->id.'-attendance' : 'seminar-attendance' }}" aria-labelledby="seminar-attendance-title">
        @if($selected)
            @php($status = $statuses[$selected->id])
            <div class="cvu-seminar-attendance-header">
                <div>
                    <h2 id="seminar-attendance-title">{{ $ongoing ? 'Ongoing seminar attendance' : 'Seminar attendance' }}</h2>
                    <h3>{{ $selected->title }} <span class="cvu-seminar-status is-{{ $status }}">{{ $labels[$status] ?? Str::headline($status) }}</span></h3>
                    <p>{{ $selected->starts_at->format('M j, Y · g:i A') }} – {{ $selected->ends_at->format($selected->starts_at->isSameDay($selected->ends_at) ? 'g:i A' : 'M j, Y · g:i A') }} · {{ $selected->venue }}</p>
                    <p class="cvu-record-muted">Showing participants for this seminar.</p>
                </div>
                <div class="cvu-seminar-registered">
                    <img src="/staff-assets/21-1926.svg" alt="">
                    <div><strong>{{ number_format($selected->attendances_count) }}</strong><span>Registered</span></div>
                </div>
            </div>
            <div class="cvu-seminar-participant-toolbar">
                <form method="get" action="{{ url('/workspace/seminars') }}#event-{{ $selected->id }}-attendance" class="cvu-record-filters" role="search" aria-label="Seminar participants">
                    <input type="hidden" name="seminar" value="{{ $selected->id }}">
                    @foreach(request()->only(['seminar_search','seminar_status']) as $name => $value)
                        @if(filled($value))<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
                    @endforeach
                    <div class="cvu-record-search">
                        <button type="submit" aria-label="Search participants"><img src="/staff-assets/21-1234.svg" alt=""></button>
                        <input type="search" name="participant_search" maxlength="150" value="{{ request('participant_search') }}" placeholder="Search name or student ID…" aria-label="Find participants by name or student ID">
                    </div>
                    <select name="course" data-submit-on-change aria-label="Participant course">
                        <option value="">All Courses</option>
                        @foreach($seminarOverview['courses'] as $course)
                            <option @selected(request('course') === $course)>{{ $course }}</option>
                        @endforeach
                    </select>
                </form>
                <a class="cvu-record-action cvu-community-outline" href="{{ request()->fullUrlWithQuery(['seminar'=>$selected->id,'export_attendance'=>1]) }}">Export CSV</a>
            </div>
            <div class="cvu-record-table" role="region" aria-label="Seminar participant roster" tabindex="0">
                <table>
                    <thead><tr><th scope="col">Student</th><th scope="col">Student ID</th><th scope="col">Contact</th><th scope="col">Course</th><th scope="col">Year</th></tr></thead>
                    <tbody>
                        @forelse($seminarOverview['participants'] as $record)
                            <tr><td><strong>{{ $record->user->name }}</strong></td><td>{{ $record->user->student_id ?: '—' }}</td><td>{{ $record->user->phone ?: '—' }}</td><td>{{ $record->user->course ?: '—' }}</td><td>{{ $record->user->year_level ?: '—' }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="cvu-record-empty">No participants match this view.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($seminarOverview['records']->isNotEmpty())
                <details class="cvu-seminar-attendance-review" @if($errors->hasAny(['review_note','status','workflow'])) open @endif>
                    <summary>Review attendance</summary>
                    @include('workspace.event-attendance', ['e' => $selected, 'records' => $seminarOverview['records']])
                </details>
            @endif
        @else
            <h2 id="seminar-attendance-title">Ongoing seminar attendance</h2>
            <p class="cvu-record-muted">No seminar is in progress. Select a seminar in the schedule to view its participants.</p>
        @endif
    </section>
</div>
