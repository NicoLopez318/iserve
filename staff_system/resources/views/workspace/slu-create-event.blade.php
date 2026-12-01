@php
    $dialogId = 'create-event';
    $eventErrors = $errors->getBag('createEvent');
    $eventValue = function (string $field, $default = '') use ($eventErrors) {
        $value = $eventErrors->any() ? old($field, $default) : $default;
        return is_scalar($value) ? $value : '';
    };
    $isPast = $eventValue('event_period') === 'past';
    $capacity = $eventValue('capacity', 100);
@endphp

<dialog id="{{ $dialogId }}" class="slu-create-event" aria-labelledby="{{ $dialogId }}-title" @if($eventErrors->any()) open data-auto-open @endif>
    <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
    <form method="post" action="/staff/events" data-create-event novalidate>
        @csrf
        <div class="slu-create-intro">
            <img src="{{ asset('design-assets/public/leadership.png') }}" alt="">
            <div>
                <h2 id="{{ $dialogId }}-title" tabindex="-1" autofocus>Create Event</h2>
                <p>Publish an upcoming activity or record a past event in the archive.</p>
            </div>
        </div>
        <dl class="slu-create-stats">
            <div><dt>Portal Visibility</dt><dd data-preview-visibility>{{ $isPast ? 'Event Archive' : 'Upcoming Events' }}</dd></div>
            <div><dt>Capacity</dt><dd data-preview-capacity>{{ $capacity !== '' ? $capacity : '—' }}</dd></div>
            <div><dt>Registered</dt><dd>0</dd></div>
            <div><dt>Attendance Verified</dt><dd>0</dd></div>
        </dl>
        <input type="hidden" name="type" value="leadership">
        @if($eventErrors->any())
            <div class="errors" role="alert">
                <p>Correct the highlighted fields to create the event.</p>
                @foreach(['type', 'custom_venue'] as $field)
                    @if($eventErrors->has($field))<p>{{ $eventErrors->first($field) }}</p>@endif
                @endforeach
            </div>
        @endif
        <section class="slu-create-section" aria-labelledby="{{ $dialogId }}-details">
            <h3 id="{{ $dialogId }}-details">Event Details</h3>
            <div class="form-grid">
                <label class="field">Event timing
                    <select name="event_period" required @if($eventErrors->has('event_period')) aria-invalid="true" aria-describedby="{{ $dialogId }}-period-error" @endif>
                        <option value="future" @selected($eventValue('event_period', 'future') === 'future')>Future event</option>
                        <option value="past" @selected($eventValue('event_period') === 'past')>Past event</option>
                    </select>
                    @if($eventErrors->has('event_period'))<span class="sfu-review-error" id="{{ $dialogId }}-period-error">{{ $eventErrors->first('event_period') }}</span>@endif
                </label>
                <label class="field">Title
                    <input name="title" value="{{ $eventValue('title') }}" required maxlength="150" @if($eventErrors->has('title')) aria-invalid="true" aria-describedby="{{ $dialogId }}-title-error" @endif>
                    @if($eventErrors->has('title'))<span class="sfu-review-error" id="{{ $dialogId }}-title-error">{{ $eventErrors->first('title') }}</span>@endif
                </label>
                <label class="field full">Description
                    <textarea name="description" required maxlength="3000" @if($eventErrors->has('description')) aria-invalid="true" aria-describedby="{{ $dialogId }}-description-error" @endif>{{ $eventValue('description') }}</textarea>
                    @if($eventErrors->has('description'))<span class="sfu-review-error" id="{{ $dialogId }}-description-error">{{ $eventErrors->first('description') }}</span>@endif
                </label>
                @include('workspace.event-venue', ['currentVenue' => $eventValue('venue'), 'venueError' => $eventErrors->first('venue'), 'venueErrorId' => $dialogId.'-venue-error'])
                @foreach(['starts_at' => 'Start Date & Time', 'ends_at' => 'End Date & Time'] as $field => $label)
                    <label class="field">{{ $label }}
                        <input type="datetime-local" name="{{ $field }}" value="{{ str_replace(' ', 'T', $eventValue($field)) }}" required @if($eventErrors->has($field)) aria-invalid="true" aria-describedby="{{ $dialogId }}-{{ $field }}-error" @endif>
                        @if($eventErrors->has($field))<span class="sfu-review-error" id="{{ $dialogId }}-{{ $field }}-error">{{ $eventErrors->first($field) }}</span>@endif
                    </label>
                @endforeach
            </div>
        </section>
        <section class="slu-create-section" aria-labelledby="{{ $dialogId }}-participation">
            <h3 id="{{ $dialogId }}-participation">Registration &amp; Participation</h3>
            <div class="form-grid">
                <label class="field">Capacity
                    <input type="number" name="capacity" min="1" max="5000" value="{{ $capacity }}" required @if($eventErrors->has('capacity')) aria-invalid="true" aria-describedby="{{ $dialogId }}-capacity-error" @endif>
                    @if($eventErrors->has('capacity'))<span class="sfu-review-error" id="{{ $dialogId }}-capacity-error">{{ $eventErrors->first('capacity') }}</span>@endif
                </label>
                <label class="field">Participation Points
                    <input type="number" name="points" min="0" max="1000" value="{{ $eventValue('points', $rules['participant'] ?? 0) }}" required @if($eventErrors->has('points')) aria-invalid="true" aria-describedby="{{ $dialogId }}-points-error" @endif>
                    @if($eventErrors->has('points'))<span class="sfu-review-error" id="{{ $dialogId }}-points-error">{{ $eventErrors->first('points') }}</span>@endif
                </label>
                <label class="field full">Participation badge (optional)
                    <input name="participation_badge" maxlength="80" value="{{ $eventValue('participation_badge') }}" placeholder="e.g. Campus Volunteer" @if($eventErrors->has('participation_badge')) aria-invalid="true" aria-describedby="{{ $dialogId }}-badge-error" @endif>
                    @if($eventErrors->has('participation_badge'))<span class="sfu-review-error" id="{{ $dialogId }}-badge-error">{{ $eventErrors->first('participation_badge') }}</span>@endif
                </label>
            </div>
        </section>
        <section class="slu-create-section slu-create-preview" aria-labelledby="{{ $dialogId }}-preview" hidden data-event-preview>
            <h3 id="{{ $dialogId }}-preview">Portal Preview</h3>
            <div class="slu-create-preview-card">
                <div class="slu-create-preview-date">
                    <strong data-preview-day>—</strong><span data-preview-month></span>
                </div>
                <div>
                    <h4 data-preview-title>Event title</h4>
                    <p data-preview-schedule>Select a date and time</p>
                    <p data-preview-venue>Select or enter a venue</p>
                    <p data-preview-rewards></p>
                    <p class="slu-create-preview-description" data-preview-description hidden></p>
                </div>
            </div>
        </section>
        <div class="slu-create-actions">
            <button type="button" class="sfu-button sfu-outline" data-close>Cancel</button>
            <button type="submit" class="sfu-button" data-create-event-submit>{{ $isPast ? 'Save to Archive' : 'Publish Now' }}</button>
        </div>
    </form>
</dialog>
