@php($selectedEvents=$events->where('type',$page==='seminars'?'seminar':'leadership'))
@if($page === 'events')
@include('workspace.slu-events')
@else
@include('workspace.cvu-seminars')
@endif
@push('dialogs')
@foreach($selectedEvents as $e)
@if($page === 'events')
    @include('workspace.slu-manage-event', ['event' => $e, 'management' => $eventCalendar['management'][$e->id] ?? []])
    @continue
@elseif($page === 'seminars' && $e->status === 'draft' && $e->starts_at->isSameDay($e->ends_at) && count($e->metadata['courses'] ?? []) <= 1 && count($e->metadata['years'] ?? []) <= 1)
    @include('workspace.cvu-create-seminar', ['draft' => $e])
    @continue
@elseif($page === 'seminars' && $e->status !== 'draft')
    @include('workspace.cvu-manage-seminar', ['seminar' => $e, 'status' => $seminarOverview['statuses'][$e->id]])
    @continue
@endif
<dialog id="event-{{$e->id}}"><button class="close-dialog" data-close aria-label="Close">×</button><form class="panel" method="post" action="/workspace/event/{{$e->id}}">@csrf<h2>Manage {{$page==='seminars'?'Seminar':'Event'}}</h2><div class="form-grid"><label class="field full">Title<input name="title" value="{{$e->title}}" required></label><label class="field full">Description<textarea name="description" required>{{$e->description}}</textarea></label>@if($page === 'events')@include('workspace.event-venue', ['currentVenue' => $e->venue])@else<label class="field">Venue<input name="venue" value="{{$e->venue}}" required></label>@endif<label class="field">Registration Limit<input type="number" name="capacity" min="1" max="5000" value="{{$e->capacity}}" required></label><label class="field">Start Date & Time<input type="datetime-local" name="starts_at" value="{{$e->starts_at->format('Y-m-d\TH:i')}}" required></label><label class="field">End Date & Time<input type="datetime-local" name="ends_at" value="{{$e->ends_at->format('Y-m-d\TH:i')}}" required></label><label class="field">Portal Visibility<select name="status">@foreach(['draft','published','completed','cancelled'] as $status)<option @selected($e->status===$status)>{{$status}}</option>@endforeach</select></label></div>@if($page==='seminars'&&isset($e->metadata['material']['name']))<p><a class="cvu-seminar-existing-material" href="{{ route('staff.seminars.material',$e) }}">{{ $e->metadata['material']['name'] }}</a></p>@endif<div class="actions"><button>Save Changes</button>@if($page==='seminars')<a class="button outline" href="{{ request()->fullUrlWithQuery(['seminar'=>$e->id,'course'=>null,'participant_search'=>null]) }}#event-{{ $e->id }}-attendance">View Attendance</a>@endif<a class="button outline" href="{{rtrim(env('USER_PORTAL_URL','http://127.0.0.1:8001'),'/')}}/{{ $page==='seminars'?'apply/seminar':'portal/leadership/events' }}" target="_blank" rel="noopener">Preview Student Portal</a></div></form></dialog>@endforeach
@if($page === 'events')
@php($attendanceDialog = old('_dialog') ?? session('attendance_dialog') ?? (session('managed_event') ? null : 'event-'.request()->integer('attendance_event').'-attendance'))
@foreach($selectedEvents as $e)
<dialog id="event-{{ $e->id }}-attendance" class="slu-event-attendance-dialog" aria-labelledby="event-{{ $e->id }}-attendance-title"
        @if($attendanceDialog === 'event-'.$e->id.'-attendance') open data-auto-open @endif>
    <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
    <div class="panel">
        @include('workspace.event-attendance', ['records' => $e->attendances])
        <div class="actions"><button type="button" class="outline" data-close data-dialog="event-{{ $e->id }}">Manage Event</button></div>
    </div>
</dialog>
@endforeach
<dialog id="venue-removal" aria-labelledby="venue-removal-title" aria-describedby="venue-removal-message">
    <div class="panel">
        <h2 id="venue-removal-title">Delete venue?</h2>
        <p id="venue-removal-message">Remove <strong data-venue-to-remove></strong> from the dropdown?</p>
        <div class="actions">
            <button type="button" class="outline" data-close autofocus>Cancel</button>
            <button type="button" data-confirm-venue-removal>Delete</button>
        </div>
    </div>
</dialog>
@endif
@endpush
