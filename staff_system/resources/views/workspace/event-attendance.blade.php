<h2 id="event-{{ $e->id }}-attendance-title">{{ $e->title }} · Participants &amp; Attendance</h2>
@if(old('_dialog') === 'event-'.$e->id.'-attendance' && $errors->any())
    <div class="errors" role="alert">
        @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif
<div class="table-wrap">
    <table>
        <thead><tr><th>Student</th><th>Student ID</th><th>Course / Year</th><th>Time In</th><th>Time Out</th><th>Attendance</th>@if($e->type === 'leadership')<th>Event task</th>@endif<th>Action</th></tr></thead>
        <tbody>
            @forelse($records as $a)
                <tr>
                    <td>{{ $a->user->name }}</td><td>{{ $a->user->student_id }}</td><td>{{ $a->user->course }} / {{ $a->user->year_level }}</td>
                    @include('workspace.attendance-time', ['record' => $a, 'side' => 'in', 'place' => $e->venue])
                    @include('workspace.attendance-time', ['record' => $a, 'side' => 'out', 'place' => $e->venue])
                    <td>
                        {{ $e->type === 'leadership' && $a->status === 'approved' ? 'Verified' : Str::headline($a->status) }}
                        @if($e->type === 'leadership' && filled($a->awarded_badge))<small class="muted">Badge earned: {{ $a->awarded_badge }}</small>@endif
                    </td>
                    @if($e->type === 'leadership')
                        <td>
                            @if(filled($a->reflection))
                                <details><summary>{{ match($a->status) { 'approved'=>'Verified reflection', 'rejected'=>'Returned reflection', default=>'Read submitted reflection' } }}</summary>
                                    <p class="text-body">{{ $a->reflection }}</p>
                                </details>
                            @else
                                <span class="muted">Awaiting reflection</span>
                            @endif
                        </td>
                    @endif
                    <td>
                        @if($a->status === 'pending')
                            <form method="post" action="/staff/attendance/{{ $a->id }}">
                                @csrf
                                <input name="review_note" required minlength="5" placeholder="Review note" aria-label="Review note">
                                @if($e->type === 'leadership')
                                    @include('workspace.event-verification-checks')
                                    <button class="table-action" name="status" value="approved">Verify Participation &amp; Task</button>
                                @else
                                    <button class="table-action" name="status" value="approved">Verify</button>
                                @endif
                                <button class="table-action outline" name="status" value="rejected">Return</button>
                            </form>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $e->type === 'leadership' ? 8 : 7 }}" class="empty">No participants.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
