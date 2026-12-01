@php
    $dialogId = 'event-'.$event->id;
    $invalid = old('_dialog') === $dialogId && $errors->any();
    $value = fn($field, $current) => $invalid && is_scalar(old($field, $current) ?? '') ? old($field, $current) : $current;
    $registered = $event->attendances->count();
    $verified = $event->attendances->where('status', 'approved')->count();
    $proposal = $management['proposal'] ?? null;
    $report = $management['report'] ?? null;
    $due = isset($management['report_due_at']) ? Carbon\Carbon::parse($management['report_due_at']) : null;
    $published = $event->status === 'published';
    $archived = $event->status === 'completed';
    $canArchive = !$archived && $event->status !== 'cancelled' && $event->ends_at->isPast()
        && (!$management || $report?->status === 'approved');
    $registrationOpen = $published && $event->starts_at->isFuture() && $registered < $event->capacity;
    $schedule = $event->starts_at->format('M j, Y · g:i A').' – '.$event->ends_at->format($event->starts_at->isSameDay($event->ends_at) ? 'g:i A' : 'M j, Y · g:i A');
    $portalPath = $archived ? 'archives' : 'events';
    $studentUrl = rtrim(config('portal.student_url'), '/').'/portal/leadership/'.$portalPath.'#event-'.$event->id;
    $badge = $event->metadata['participation_badge'] ?? null;
@endphp

<dialog id="{{ $dialogId }}" class="slu-create-event slu-manage-event" aria-labelledby="{{ $dialogId }}-title"
        @if($invalid || session('managed_event') === $event->id) open data-auto-open @endif>
    <button type="button" class="close-dialog" data-close aria-label="Close event details">×</button>
    <form method="post" action="/workspace/event/{{ $event->id }}" novalidate>
        @csrf
        <button type="submit" hidden>Save Changes</button>
        <div class="slu-create-intro">
            <img src="{{ asset('design-assets/public/leadership.png') }}" alt="">
            <div>
                <p class="slu-manage-label">Manage Event</p>
                <h2 id="{{ $dialogId }}-title" tabindex="-1" autofocus>{{ $event->title }}</h2>
                <p>{{ $schedule }}</p>
                <p>{{ $event->venue }}</p>
                <a class="slu-manage-edit" href="#{{ $dialogId }}-editor" data-event-edit="title">Edit event details</a>
            </div>
        </div>

        <dl class="slu-create-stats">
            <div><dt>Portal Visibility</dt><dd class="{{ $published ? 'slu-manage-positive' : '' }}">{{ $archived ? 'Archived' : Str::headline($event->status) }}</dd></div>
            <div><dt>Capacity</dt><dd>{{ number_format($event->capacity) }}</dd></div>
            <div><dt>Registered</dt><dd>{{ number_format($registered) }}</dd></div>
            <div><dt>Attendance Verified</dt><dd>{{ number_format($verified) }}</dd></div>
        </dl>
        @if($proposal)
            <div class="slu-manage-proposal">
                <span>Proposal <strong>{{ $proposal->ticket }}</strong></span>
                @if($proposal->reviewed_at)
                    <span>Reviewed <strong>{{ $proposal->reviewed_at->format('M j, Y') }}</strong></span>
                @endif
            </div>
        @endif

        <div class="slu-manage-options">
            <section>
                <div>
                    <h3>Registration</h3>
                    <p @class(['slu-manage-positive' => $registrationOpen])>
                        @if($registrationOpen) Open until {{ $event->starts_at->format('M j, Y · g:i A') }}
                        @elseif($published && $event->starts_at->isFuture()) Capacity reached
                        @else Closed @endif
                    </p>
                </div>
                <a class="sfu-button" href="#{{ $dialogId }}-editor" data-event-edit="capacity">Manage Registration</a>
            </section>
            <section>
                <div>
                    <h3>Attendance</h3>
                    <p>Review recorded times and submitted reflections.</p>
                </div>
                <button type="button" class="sfu-button" data-close data-dialog="{{ $dialogId }}-attendance">Open Attendance</button>
            </section>
            <section>
                <div>
                    <h3>Completion Report</h3>
                    @if($report)
                        <p><a href="{{ url('/workspace/proposals').'?review='.$report->id }}">{{ $report->ticket }} · {{ Str::headline($report->status) }}</a></p>
                    @elseif($due)
                        <p>Due {{ $due->format('M j, Y') }}</p>
                    @else
                        <p>No linked completion report.</p>
                    @endif
                </div>
                @if($published || $event->status === 'draft')
                    <button type="submit" class="sfu-button" name="visibility_action" value="{{ $published ? 'unpublish' : 'publish' }}">{{ $published ? 'Unpublish Event' : 'Publish Event' }}</button>
                @endif
            </section>
        </div>

        <details id="{{ $dialogId }}-editor" class="slu-create-section slu-manage-editor" @if($invalid) open @endif>
            <summary>Edit event details</summary>
            @if($invalid)
                <div class="errors" role="alert">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <div class="form-grid">
                <label class="field full">Title<input name="title" value="{{ $value('title', $event->title) }}" maxlength="150" required></label>
                <label class="field full">Description<textarea name="description" maxlength="3000" required>{{ $value('description', $event->description) }}</textarea></label>
                @include('workspace.event-venue', ['currentVenue' => $value('venue', $event->venue)])
                <label class="field">Start Date &amp; Time<input type="datetime-local" name="starts_at" value="{{ $value('starts_at', $event->starts_at->format('Y-m-d\TH:i')) }}" required></label>
                <label class="field">End Date &amp; Time<input type="datetime-local" name="ends_at" value="{{ $value('ends_at', $event->ends_at->format('Y-m-d\TH:i')) }}" required></label>
                <label class="field">Registration Limit<input type="number" name="capacity" min="1" max="5000" value="{{ $value('capacity', $event->capacity) }}" required></label>
                <label class="field">Portal Visibility
                    <select name="status">
                        @foreach(['draft', 'published', 'completed', 'cancelled'] as $status)
                            <option value="{{ $status }}" @selected($value('status', $event->status) === $status)>{{ $status === 'completed' ? 'Archived' : Str::headline($status) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">Participation Points<input name="points" type="number" min="0" max="1000" value="{{ $value('points', $event->points) }}" required></label>
                <label class="field">Participation badge (optional)<input name="participation_badge" maxlength="80" value="{{ $value('participation_badge', $badge) }}"></label>
            </div>
        </details>

        <section class="slu-create-section slu-manage-preview" aria-labelledby="{{ $dialogId }}-preview">
            <div class="slu-manage-preview-heading">
                <h3 id="{{ $dialogId }}-preview">Portal Preview</h3>
                @if($published || $archived)
                    <a class="sfu-button" href="{{ $studentUrl }}" target="_blank" rel="noopener">Preview Student Portal <span aria-hidden="true">↗</span></a>
                @endif
            </div>
            <div class="slu-create-intro">
                <img src="{{ asset('design-assets/public/leadership.png') }}" alt="">
                <div>
                    <h4>{{ $event->title }}</h4>
                    <p>{{ $schedule }}</p>
                    <p>{{ $event->venue }}</p>
                    <p>Earn {{ number_format($event->points) }} EXP @if(filled($badge)) · {{ $badge }} badge @endif</p>
                    <p class="slu-manage-description">{{ $event->description }}</p>
                </div>
            </div>
        </section>

        <div class="slu-create-actions">
            @unless($archived)
                <button type="submit" class="sfu-button sfu-outline" name="visibility_action" value="archive" @disabled(!$canArchive) @unless($canArchive) aria-describedby="{{ $dialogId }}-archive-help" @endunless>Move to Archive</button>
            @endunless
            <button type="submit" class="sfu-button">Save Changes</button>
        </div>
        @if(!$canArchive && !$archived)
            <p class="slu-manage-archive-help" id="{{ $dialogId }}-archive-help">
                @if($event->status === 'cancelled') Cancelled events stay in the staff event list.
                @elseif($event->ends_at->isFuture()) Archiving opens after the event ends.
                @else The completion report must be approved before archiving. @endif
            </p>
        @endif
    </form>
</dialog>
