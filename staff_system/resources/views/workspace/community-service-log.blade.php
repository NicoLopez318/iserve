<article id="service-log-{{ $log->id }}" class="cvu-service-log" aria-label="Service log for {{ $log->user->name }}">
    <div class="cvu-service-log-student">
        <strong>{{ $log->user->name }}</strong>
        <span>{{ $log->assignment->record_number }}</span>
    </div>
    @foreach(['in' => 'Time In', 'out' => 'Time Out'] as $side => $label)
        @php($time = $log->{'time_'.$side})
        @php($photo = $log->{'photo_'.$side})
        <div class="cvu-service-log-time">
            <strong>{{ $label }}</strong>
            @if($time)
                <time datetime="{{ $time->toAtomString() }}">{{ $time->isToday() ? $time->format('g:i A') : $time->format('M j, g:i A') }}</time>
            @else
                <span>—</span>
            @endif
            @if($photo)
                <a href="{{ url('/staff/attendance/'.$log->id.'/evidence/'.$side) }}?preview=1" target="_blank" rel="noopener">
                    <span aria-hidden="true">📎</span> View {{ $label }} photo
                </a>
            @endif
            @include('workspace.community-log-location', ['location' => $side === 'in' ? $log->check_in_location : $log->check_out_location])
        </div>
    @endforeach
    <div class="cvu-service-log-actions">
        @if($log->status === 'pending' && $log->time_out)
            @foreach(['rejected' => 'Request Report', 'approved' => 'Verify Log'] as $decision => $label)
                @php($dialogId = 'service-log-'.$log->id.'-'.$decision)
                <button type="button" @class(['cvu-record-action', 'cvu-community-outline' => $decision === 'rejected', 'cvu-service-verify' => $decision === 'approved']) data-dialog="{{ $dialogId }}">{{ $label }}</button>
                @push('dialogs')
                    <dialog id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title">
                        <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
                        <form class="panel" method="post" action="{{ url('/staff/attendance/'.$log->id) }}">
                            @csrf
                            <input type="hidden" name="_dialog" value="{{ $dialogId }}">
                            <input type="hidden" name="status" value="{{ $decision }}">
                            <h2 id="{{ $dialogId }}-title">{{ $label }}</h2>
                            <p>{{ $log->user->name }} · {{ $log->assignment->record_number }}</p>
                            <label class="field">{{ $decision === 'approved' ? 'Verification note' : 'Report instructions for the student' }}
                                <textarea name="review_note" minlength="5" maxlength="1000" required></textarea>
                            </label>
                            <div class="actions"><button type="submit">{{ $label }}</button></div>
                        </form>
                    </dialog>
                @endpush
            @endforeach
        @else
            <span class="cvu-record-status is-{{ $log->status }}">{{ match($log->status) {
                'approved' => 'Verified', 'rejected' => 'Returned', default => 'Awaiting Time Out',
            } }}</span>
        @endif
    </div>
</article>
