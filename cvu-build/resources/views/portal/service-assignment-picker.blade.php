@if($assignment)
    <section class="panel">
        @if($assignments->count() > 1)
            <form method="get">
                <label>Violation
                    <select name="assignment">
                        @foreach($assignments as $record)
                            @php($locked = $blockedAssignmentIds->contains((int) $record->id))
                            <option value="{{ $record->id }}" @selected($assignment->id === $record->id) @disabled($locked)>
                                {{ $record->record_number }} · {{ $record->offense }} ({{ ucfirst($record->status) }})
                            </option>
                        @endforeach
                    </select>
                </label>
                <button class="btn primary">View Record</button>
            </form>
            @if($blockedAssignmentIds->isNotEmpty())
                <p class="muted">Complete your earliest active violation before opening a later violation.</p>
            @endif
        @else
            <p><strong>{{ $assignment->record_number }}</strong> · {{ $assignment->offense }}</p>
        @endif
    </section>
@endif
