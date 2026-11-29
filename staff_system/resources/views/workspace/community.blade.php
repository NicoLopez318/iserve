<div class="cvu-community-page cvu-record-list">
    <div class="cvu-community-toolbar">
        <button type="button" data-dialog="assign-student" class="cvu-record-action"><span aria-hidden="true">＋</span> Add Student</button>
        <a href="{{ request()->fullUrlWithQuery(['export' => 1]) }}" class="cvu-record-action cvu-community-outline">Export</a>
    </div>
    <section class="cvu-stat-grid" aria-label="Community service summary">
        @foreach($design['cards'] as $card)
            <div class="cvu-stat">
                <span class="cvu-stat-icon"><img src="/staff-assets/{{ $card['icon'] }}" alt=""></span>
                <div><strong>{{ $card['value'] }}</strong><span>{{ $card['label'] }}</span></div>
            </div>
        @endforeach
    </section>

    <div class="cvu-community-navigation">
        <nav aria-label="Community service records">
            <a href="{{ url('/workspace/community') }}" @if(!$community['archive'] && !$community['new']) aria-current="page" @endif>Ongoing</a>
            <a href="{{ url('/workspace/community?tab=new') }}" @if($community['new']) aria-current="page" @endif>New Case</a>
        </nav>
        <a href="{{ url('/workspace/community?archive=1') }}" class="cvu-archive-link" @if($community['archive']) aria-current="page" @endif>
            <img src="/staff-assets/21-1230.svg" alt="">
            <span><strong>Find Archived</strong><small>{{ $community['archivedCount'] }} archived</small></span>
            <span class="cvu-archive-arrow" aria-hidden="true">›</span>
        </a>
    </div>

    <p class="cvu-community-hint"><span aria-hidden="true">ⓘ</span>
        {{ $community['new'] ? 'Names and student numbers identify complaint filers. Use Assign to select the student who will serve.' : 'Use the complaint reference when assigning community service from a complaint.' }}
    </p>

    <section @class(['cvu-panel cvu-record-panel', 'cvu-community-new-cases' => $community['new']]) aria-labelledby="community-record-title">
        <h2 id="community-record-title"><img src="/staff-assets/21-1112.svg" alt="">
            {{ $community['archive'] ? 'Archived Service Assignments' : ($community['new'] ? 'From Complaints' : 'Active Service Assignment') }}
        </h2>
        <div class="cvu-community-records">
            <form method="get" action="{{ url('/workspace/community') }}" class="cvu-record-filters" role="search">
                @if($community['archive'])<input type="hidden" name="archive" value="1">@endif
                @if($community['new'])<input type="hidden" name="tab" value="new">@endif
                <div class="cvu-record-search">
                    <button type="submit" aria-label="Search community service"><img src="/staff-assets/21-1234.svg" alt=""></button>
                    <input type="search" name="search" maxlength="200" value="{{ request('search') }}" placeholder="Search student ID or case…" aria-label="Search by student name, ID, or case">
                </div>
                <select name="source" data-submit-on-change aria-label="Assignment source">
                    <option value="">All Sources</option>
                    @foreach($community['new'] ? ['Complaint'] : ['Complaint', 'Manual'] as $source)
                        <option value="{{ $source }}" @selected(request('source') === $source)>{{ $source }}</option>
                    @endforeach
                </select>
                <select name="status" data-submit-on-change aria-label="Assignment status">
                    <option value="">All Statuses</option>
                    @foreach($community['statuses'] as $status => $label)
                        @continue($community['new'] && $status !== 'awaiting-assignment')
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
            <div class="cvu-record-table" role="region" aria-labelledby="community-record-title" tabindex="0">
                <table>
                    @if($community['new'])
                        <thead><tr><th scope="col">Case Reference</th><th scope="col">Name</th><th scope="col">Student Number</th><th scope="col">Case</th><th scope="col">Action</th></tr></thead>
                    @else
                        <thead><tr><th scope="col">Student</th><th scope="col">Source</th><th scope="col">Verified Hours</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                    @endif
                    <tbody>
                        @forelse($community['rows'] as $row)
                            @if($community['new'])
                                <tr>
                                    <td class="cvu-record-muted">{{ $row['reference'] }}</td>
                                    <td><strong>{{ $row['user']->name }}</strong></td>
                                    <td class="cvu-record-muted">{{ $row['user']->student_id ?: '—' }}</td>
                                    <td>{{ $row['case'] ?: '—' }}</td>
                                    <td><button type="button" class="cvu-record-action" data-dialog="assign-student"
                                        data-draft="{{ json_encode(['fields' => ['offense' => 'Complaint '.$row['reference']]]) }}">Assign</button></td>
                                </tr>
                            @else
                                <tr>
                                    <td><strong>{{ $row['user']->name }}</strong><small>{{ $row['reference'] }}</small></td>
                                    <td>{{ $row['source'] }}</td>
                                    <td>
                                        @php($progress = min(100, (int) round($row['minutes'] / max(1, $row['required']) * 100)))
                                        <span class="cvu-record-muted">{{ round($row['minutes'] / 60, 2) }} / {{ round($row['required'] / 60, 2) }} h</span>
                                        <div class="cvu-service-progress">
                                            <progress value="{{ $progress }}" max="100" aria-label="Verified hours for {{ $row['reference'] }}"></progress><span>{{ $progress }}%</span>
                                        </div>
                                    </td>
                                    <td><span class="cvu-record-status is-{{ $row['status'] }}">{{ $community['statuses'][$row['status']] }}</span></td>
                                    <td><button type="button" class="cvu-record-action" data-dialog="assignment-{{ $row['record']->id }}">{{ $row['status'] === 'in-progress' ? 'Monitor' : 'Review' }}</button></td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="5" class="empty">{{ $community['new'] ? 'No new cases match this view.' : 'No community service records match this view.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    @unless($community['new'])
    <section class="cvu-panel cvu-community-logs" id="attendance-verification" aria-labelledby="service-logs-title">
        <h2 id="service-logs-title">Today’s service logs</h2>
        @forelse($community['todayLogs'] as $log)
            @include('workspace.community-service-log', ['log' => $log])
        @empty
            <p class="empty">No service logs today.</p>
        @endforelse
        @if($community['earlierLogs']->isNotEmpty())
            <h3>Earlier logs awaiting verification</h3>
            @foreach($community['earlierLogs'] as $log)
                @include('workspace.community-service-log', ['log' => $log])
            @endforeach
        @endif
    </section>
    @endunless
</div>
@include('workspace.drafts',['draftKind'=>'assignment'])
@unless($community['new'])
@include('workspace.pending-community-service')
<details class="panel" @if($errors->hasAny(['Minor.*','Major.*'])) open @endif>
    <summary>Community service hour limits</summary>
    <p class="muted">Set the approved range for each violation type. Use the same minimum and maximum for a fixed number of hours.</p>
    @if(!$communityHourLimits)
        <p class="muted">The general 1–500 hour limit applies until you save these ranges.</p>
    @endif
    <form method="post" action="{{ route('staff.community.hour-limits') }}">
        @csrf
        <div class="form-grid">
            @foreach(['Minor','Major'] as $severity)
                @foreach(['min'=>'minimum','max'=>'maximum'] as $bound=>$label)
                    <label class="field">{{ $severity }} {{ $label }} hours
                        <input name="{{ $severity }}[{{ $bound }}]" type="number" min="1" max="500" required
                            value="{{ old($severity.'.'.$bound,$communityHourLimits[$severity][$bound]??'') }}">
                    </label>
                @endforeach
            @endforeach
        </div>
        <div class="actions"><button type="submit">Save Hour Limits</button></div>
    </form>
</details>
<div class="panel" id="duty-journal"><h2>Duty Journal</h2>@forelse($journals as $journal)<article id="service-journal-{{ $journal->id }}" class="summary-line"><div><strong>{{$journal->assignment->user->name}} · Module {{$journal->module}}</strong><small>{{$journal->assignment->record_number}} · {{$journal->assignment->offense}}</small><p class="text-body">{{$journal->answer}}</p></div><form method="post" action="/staff/journals/{{$journal->id}}">@csrf<button class="table-action" name="status" value="approved">Approve</button><button class="table-action outline" name="status" value="rejected">Return</button></form></article>@empty<p class="empty">No journals awaiting review.</p>@endforelse</div>
@endunless
@push('dialogs')
@foreach($assignments as $a)
@include('workspace.community-assignment-monitor', ['assignment' => $a, 'complaintIds' => $community['complaintIds']])
<dialog id="edit-assignment-{{$a->id}}"><button class="close-dialog" data-close aria-label="Close">×</button><form class="panel" method="post" action="/workspace/assignment/{{$a->id}}">@csrf<h2>Edit Assignment</h2>
<p class="muted">{{ $a->severity }} violation.
    @if($limit=$communityHourLimits[$a->severity]??null)
        Enter {{ $limit['min'] }} to {{ $limit['max'] }} hours when changing the requirement.
    @endif
</p><div class="form-grid"><label class="field">Deployment<input name="department" value="{{$a->department}}" required></label><label class="field">Supervisor<input name="supervisor" value="{{$a->supervisor}}" required></label><label class="field">Required Hours<input type="number" name="required_hours" value="{{$a->required_minutes/60}}" min="1" max="500" required></label><label class="field full">Note<textarea name="note">{{$a->note}}</textarea></label></div><div class="actions"><button>Save Changes</button></div></form></dialog>@endforeach
@endpush
