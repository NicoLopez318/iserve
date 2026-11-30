@php
    $editing = $slot !== null;
    $booked = $slot['booked'] ?? 0;
    $restoring = $errors->any() && old('_dialog') === $dialogId;
    $value = static function ($field, $default = '') use ($restoring, $slot) {
        $saved = $slot[$field] ?? $default;
        $input = $restoring ? old($field, $saved) : $saved;
        return is_scalar($input) ? $input : $saved;
    };
@endphp
<dialog id="{{ $dialogId }}" @class(['cvu-edit-clearance-slot'=>$editing, 'cvu-seminar-form-dialog cvu-seminar-manage-secondary'=>!$editing]) aria-labelledby="{{ $dialogId }}-title" @if($restoring) open data-auto-open @endif>
    @unless($editing)<button type="button" class="close-dialog" data-close aria-label="Close">×</button>@endunless
    <h2 id="{{ $dialogId }}-title" tabindex="-1" autofocus>{{ $editing ? 'Edit slot' : 'Add Available Date' }}</h2>
    @if($editing)<p class="cvu-edit-slot-date">{{ $day->format('M j, Y') }}</p>@endif
    @if($restoring)
        <div class="errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif
    <form method="post" action="{{ url('/workspace/slots') }}" data-server-restored>
        @csrf
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">
        <input type="hidden" name="availability_form" value="1">
        @if($editing)
            <input type="hidden" name="slot_key" value="{{ $slotKey }}">
            <div class="cvu-edit-slot-times">
                <label>Start Time
                    <input type="time" name="start" value="{{ $value('start') }}" required @readonly($booked > 0)>
                </label>
                <label>End Time
                    <input type="time" name="end" value="{{ $value('end') }}" required>
                </label>
            </div>
            <label>Booking Status
                <select name="open">
                    <option value="1" @selected((bool)$value('open', true))>Open for booking</option>
                    <option value="0" @selected(!(bool)$value('open', true))>Closed for booking</option>
                </select>
            </label>
            <label>Optional internal note
                <textarea name="note" rows="3" maxlength="300" placeholder="Office availability notes">{{ $value('note') }}</textarea>
            </label>
            <details class="cvu-edit-slot-settings" @if($restoring && $errors->hasAny(['date','capacity'])) open @endif>
                <summary>Date and capacity</summary>
                <div class="cvu-edit-slot-times">
                    <label>Date
                        <input type="date" name="date" value="{{ $value('date') }}" min="{{ today()->toDateString() }}" required @readonly($booked > 0)>
                    </label>
                    <label>Capacity
                        <input type="number" name="capacity" value="{{ $value('capacity') }}" min="{{ max(1, $booked) }}" max="100" required>
                    </label>
                </div>
                @if($booked > 0)<p>Date and start time stay fixed while the slot has bookings.</p>@endif
            </details>
            <div class="cvu-edit-slot-actions">
                <button type="submit">Save Changes</button>
                <button type="button" class="outline" data-close>Cancel</button>
            </div>
            <p class="cvu-edit-slot-hint">Students can select open slots with available places.</p>
        @else
        <div class="cvu-seminar-form-grid">
            <label>Date<input type="date" name="date" value="{{ $value('date', max(today()->toDateString(), $day->toDateString())) }}" min="{{ today()->toDateString() }}" required></label>
            <label>Capacity<input type="number" name="capacity" value="{{ $value('capacity', 1) }}" min="1" max="100" required></label>
            <label>Start Time<input type="time" name="start" value="{{ $value('start') }}" required></label>
            <label>End Time<input type="time" name="end" value="{{ $value('end') }}" required></label>
            <label class="full check"><input type="hidden" name="open" value="0"><input type="checkbox" name="open" value="1" @checked($value('open', true))> Open for booking</label>
            <label class="full">Office Availability Notes<textarea name="note" maxlength="300">{{ $value('note') }}</textarea></label>
        </div>
        <div class="cvu-seminar-form-actions">
            <button type="button" class="outline" data-close>Back</button>
            <button type="submit">Save Changes</button>
        </div>
        @endif
    </form>
</dialog>
