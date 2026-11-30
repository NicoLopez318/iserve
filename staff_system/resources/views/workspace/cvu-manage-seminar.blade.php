@php
    $dialog = 'event-'.$seminar->id;
    $metadata = $seminar->metadata ?? [];
    $registered = $seminar->attendances_count;
    $capacity = $seminar->capacity;
    $remaining = max(0, $capacity - $registered);
    $percent = (int) round(100 * $registered / max(1, $capacity));
    $deadline = filled($metadata['deadline'] ?? null) ? Carbon\Carbon::parse($metadata['deadline']) : null;
    $registrationOpen = $seminar->status === 'published' && $seminar->ends_at->isFuture()
        && (!$deadline || now()->lte($deadline->copy()->endOfDay())) && $remaining > 0;
    $dateLabel = $seminar->starts_at->format('M j, Y, g:i A').' – '.$seminar->ends_at->format(
        $seminar->starts_at->isSameDay($seminar->ends_at) ? 'g:i A' : 'M j, Y, g:i A'
    );
    $facts = [
        'Scheduled' => $dateLabel,
        'Venue' => $seminar->venue,
        'Session' => $metadata['session'] ?? $metadata['category'] ?? null,
        'Facilitator' => $metadata['facilitator'] ?? null,
        'Capacity' => number_format($capacity),
        'Registration' => number_format($registered).' Registered ('.$percent.'%)',
        'Deadline' => $deadline?->format('M j, Y'),
        'Target Audience' => $metadata['target_audience'] ?? null,
    ];
    $attendanceUrl = request()->fullUrlWithQuery(['seminar'=>$seminar->id,'course'=>null,'participant_search'=>null]).'#'.$dialog.'-attendance';
    $canNotify = $registered > 0 && in_array($seminar->status, ['published', 'completed'], true);
    $canCancel = $seminar->status !== 'cancelled';
    $editId = $dialog.'-edit';
    $editValue = fn($field, $fallback) => old('_dialog') === $editId && is_scalar(old($field, $fallback)) ? old($field, $fallback) : $fallback;
@endphp

<dialog id="{{ $dialog }}" class="cvu-seminar-manage" aria-labelledby="{{ $dialog }}-title">
    <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
    <div class="cvu-seminar-manage-heading">
        <div>
            <h2 id="{{ $dialog }}-title" tabindex="-1" autofocus>Manage Seminar</h2>
            <p>{{ $seminar->title }}</p>
        </div>
        <span class="cvu-seminar-manage-badge is-{{ $status }}">{{ $seminarOverview['labels'][$status] ?? Str::headline($status) }}</span>
    </div>

    <section class="cvu-seminar-manage-panel" aria-labelledby="{{ $dialog }}-details">
        <h3 id="{{ $dialog }}-details">Seminar Details</h3>
        <dl>
            @foreach($facts as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ filled($value) ? $value : '—' }}</dd></div>
            @endforeach
            <div><dt>Portal Status</dt><dd @class(['cvu-seminar-positive' => $seminar->status === 'published'])>{{ Str::headline($seminar->status) }}</dd></div>
            <div><dt>Registration Status</dt><dd @class(['cvu-seminar-positive' => $registrationOpen])>{{ $registrationOpen ? 'Open' : 'Closed' }}</dd></div>
        </dl>
        @if(isset($metadata['material']['name']))
            <a class="cvu-seminar-existing-material" href="{{ route('staff.seminars.material',$seminar) }}">{{ $metadata['material']['name'] }}</a>
        @endif
    </section>

    <section class="cvu-seminar-manage-panel" aria-labelledby="{{ $dialog }}-participants">
        <h3 id="{{ $dialog }}-participants">Participant Status</h3>
        <div class="cvu-seminar-manage-counts">
            <a href="{{ $attendanceUrl }}" aria-label="View {{ number_format($registered) }} registered participants">
                <span class="cvu-seminar-person" aria-hidden="true"></span>
                <div><strong>{{ number_format($registered) }}</strong><small>Registered</small></div>
            </a>
            <div>
                <span class="cvu-seminar-person" aria-hidden="true"></span>
                <div><strong>{{ number_format($remaining) }}</strong><small>Available Slots</small></div>
            </div>
        </div>
    </section>

    <div class="cvu-seminar-manage-actions">
        <button type="button" class="cvu-review-action" data-dialog="{{ $editId }}">Edit Details</button>
        <button type="button" class="cvu-review-action" data-dialog="{{ $dialog }}-notify" @disabled(!$canNotify)>Notify Participants</button>
        <button type="button" class="cvu-review-action cvu-review-primary" data-dialog="{{ $dialog }}-cancel" @disabled(!$canCancel)>Cancel Seminar</button>
    </div>
</dialog>

<dialog id="{{ $editId }}" class="cvu-seminar-form-dialog" aria-labelledby="{{ $editId }}-title">
    <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
    <h2 id="{{ $editId }}-title" tabindex="-1" autofocus>Edit Seminar Details</h2>
    @if(old('_dialog') === $editId && $errors->any())
        <div class="errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif
    <form method="post" action="{{ url('/workspace/event/'.$seminar->id) }}">
        @csrf
        <div class="cvu-seminar-form-grid">
            <label class="full">Seminar Title<input name="title" value="{{ $editValue('title', $seminar->title) }}" maxlength="150" required></label>
            <label class="full">Description<textarea name="description" required maxlength="3000">{{ $editValue('description', $seminar->description) }}</textarea></label>
            <label>Venue<input name="venue" value="{{ $editValue('venue', $seminar->venue) }}" maxlength="120" required></label>
            <label>Participant Capacity<input type="number" name="capacity" value="{{ $editValue('capacity', $seminar->capacity) }}" min="1" max="5000" required></label>
            <label>Start Date &amp; Time<input type="datetime-local" name="starts_at" value="{{ $editValue('starts_at', $seminar->starts_at->format('Y-m-d\TH:i')) }}" required></label>
            <label>End Date &amp; Time<input type="datetime-local" name="ends_at" value="{{ $editValue('ends_at', $seminar->ends_at->format('Y-m-d\TH:i')) }}" required></label>
            <label>Session<input name="session" value="{{ $editValue('session', $metadata['session'] ?? '') }}" maxlength="150"></label>
            <label>Facilitator<input name="facilitator" value="{{ $editValue('facilitator', $metadata['facilitator'] ?? '') }}" maxlength="150"></label>
            <label>Registration Deadline<input type="date" name="deadline" value="{{ $editValue('deadline', $deadline?->format('Y-m-d')) }}"></label>
            <label>Target Audience<input name="target_audience" value="{{ $editValue('target_audience', $metadata['target_audience'] ?? '') }}" maxlength="150"></label>
            <label>Portal Status
                <select name="status">
                    @foreach($seminar->status === 'cancelled' ? ['draft','published','completed','cancelled'] : ['draft','published','completed'] as $option)
                        <option value="{{ $option }}" @selected($editValue('status', $seminar->status) === $option)>{{ Str::headline($option) }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="cvu-seminar-form-actions">
            <a class="cvu-review-action cvu-seminar-preview" href="{{ rtrim(config('portal.student_url'), '/').'/apply/seminar?event='.$seminar->id }}" target="_blank" rel="noopener">Preview Student Portal</a>
            <button type="button" class="outline" data-close>Back</button>
            <button type="submit">Save Changes</button>
        </div>
    </form>
</dialog>

@if($canNotify)
    <dialog id="{{ $dialog }}-notify" class="cvu-seminar-form-dialog cvu-seminar-manage-secondary" aria-labelledby="{{ $dialog }}-notify-title">
        <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
        <h2 id="{{ $dialog }}-notify-title" tabindex="-1" autofocus>Notify Participants</h2>
        <p>Send an update about {{ $seminar->title }} to registered participants.</p>
        @if(old('_dialog') === $dialog.'-notify' && $errors->any())
            <div class="errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        <form method="post" action="{{ route('staff.seminars.notify',$seminar) }}">
            @csrf
            <div class="cvu-seminar-form-grid">
                <label class="full">Message<textarea name="message" maxlength="1500" rows="4" required>{{ old('_dialog') === $dialog.'-notify' && is_string(old('message')) ? old('message') : '' }}</textarea></label>
            </div>
            <div class="cvu-seminar-form-actions">
                <button type="button" class="outline" data-close>Back</button>
                <button type="submit">Send Notification</button>
            </div>
        </form>
    </dialog>
@endif

@if($canCancel)
    <dialog id="{{ $dialog }}-cancel" class="cvu-seminar-form-dialog cvu-seminar-manage-secondary" aria-labelledby="{{ $dialog }}-cancel-title">
        <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
        <h2 id="{{ $dialog }}-cancel-title" tabindex="-1" autofocus>Cancel Seminar?</h2>
        <p>Cancelling <strong>{{ $seminar->title }}</strong> closes registration and notifies registered participants.</p>
        <form method="post" action="{{ route('staff.seminars.cancel',$seminar) }}">
            @csrf
            <div class="cvu-seminar-form-actions">
                <button type="button" class="outline" data-close>Back</button>
                <button type="submit">Confirm Cancellation</button>
            </div>
        </form>
    </dialog>
@endif
