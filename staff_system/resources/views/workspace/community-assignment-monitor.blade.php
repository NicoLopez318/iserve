@php
    $dialogId = 'assignment-'.$assignment->id;
    $student = $assignment->user;
    $support = $community['support'][$assignment->id] ?? [];
    $studentInfo = array_filter([$student->student_id, $student->course, $student->year_level]);
    $references = $assignment->complaintReferences();
    $logs = $assignment->attendances->sortByDesc('time_in');
    $pendingLogs = $logs->where('status', 'pending')->count();
    $verifiedMinutes = $logs->where('status', 'approved')->sum('minutes');
    $remainingMinutes = max(0, $assignment->required_minutes - $verifiedMinutes);
    $progress = min(100, (int) round($verifiedMinutes / max(1, $assignment->required_minutes) * 100));
    $journals = $assignment->journals->sortByDesc('updated_at');
    $latestJournal = $journals->first();
    $requiredModules = array_keys(config('portal.journals'));
    $approvedModules = $journals->where('status', 'approved')->whereIn('module', $requiredModules)->pluck('module')->unique()->count();
    $clockedIn = $logs->where('status', 'in_progress')->whereNull('time_out')->isNotEmpty();
    $completionHint = match (true) {
        $clockedIn => 'Record Time Out before completing this assignment.',
        $remainingMinutes > 0 || $approvedModules < count($requiredModules) => 'Verify required hours and all journal modules first.',
        default => null,
    };
    $schedule = null;
    if (preg_match('/^Start: (\d{4}-\d{2}-\d{2}); Target: \d{4}-\d{2}-\d{2}; Duty: ((?:[01]\d|2[0-3]):[0-5]\d) - ((?:[01]\d|2[0-3]):[0-5]\d)\s*$/m', $assignment->note ?? '', $duty)) {
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $duty[1]);
        if ($start && $start->format('Y-m-d') === $duty[1]) {
            $schedule = $start->format('M j').' · '.DateTimeImmutable::createFromFormat('!H:i', $duty[2])->format('g:i A')
                .' – '.DateTimeImmutable::createFromFormat('!H:i', $duty[3])->format('g:i A');
        }
    }
@endphp
<dialog id="{{ $dialogId }}" class="cvu-assignment-monitor" aria-labelledby="{{ $dialogId }}-title"
    @if(session('community_feedback_assignment') === $assignment->id) data-auto-open @endif>
    <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
    <h2 id="{{ $dialogId }}-title" tabindex="-1" autofocus>Service Assignment</h2>
    <div class="cvu-assignment-monitor-body">
        <div class="cvu-assignment-student">
            <strong>{{ $student->name }}</strong>
            @if($studentInfo)<span>{{ implode(' · ', $studentInfo) }}</span>@endif
        </div>
        <dl class="cvu-case-facts">
            <div class="cvu-fact-wide">
                <dt>Case</dt>
                <dd class="cvu-assignment-case">
                    <span>{{ $assignment->record_number }}</span>
                    @forelse($references as $reference)
                        @if(isset($complaintIds[$reference]))
                            <a href="{{ url('/workspace/complaints?review='.$complaintIds[$reference]) }}">{{ $reference }}</a>
                        @else
                            <span>{{ $reference }}</span>
                        @endif
                    @empty
                        <span>{{ $assignment->offense }}</span>
                    @endforelse
                </dd>
            </div>
            <div><dt>Source</dt><dd>{{ $references ? 'Complaint' : 'Manual' }}</dd></div>
        </dl>
        @if(filled($support['decision'] ?? null))
            <section class="cvu-assignment-section">
                <h3>Decision / service requirement</h3>
                <p class="text-body">{{ $support['decision'] }}</p>
            </section>
        @endif
        <section class="cvu-assignment-section" aria-labelledby="{{ $dialogId }}-progress">
            <h3 id="{{ $dialogId }}-progress">Progress</h3>
            <p>{{ round($verifiedMinutes / 60, 2) }} / {{ round($assignment->required_minutes / 60, 2) }} h verified</p>
            <div class="cvu-service-progress">
                <progress value="{{ $progress }}" max="100" aria-labelledby="{{ $dialogId }}-progress"></progress><span>{{ $progress }}%</span>
            </div>
            <small>{{ round($remainingMinutes / 60, 2) }} hours remaining</small>
        </section>
        <section class="cvu-assignment-section">
            <dl class="cvu-case-facts">
                <div><dt>Deployment</dt><dd>{{ $assignment->department }}</dd></div>
                <div><dt>Supervisor</dt><dd>{{ $assignment->supervisor }}</dd></div>
                <div class="cvu-fact-wide"><dt>Duty Schedule</dt><dd>{{ $schedule ?? '—' }}</dd></div>
            </dl>
            @if($assignment->status === 'active')
                <button type="button" class="cvu-review-action cvu-assignment-edit" data-dialog="edit-assignment-{{ $assignment->id }}">Edit Assignment</button>
            @endif
        </section>
        <section class="cvu-assignment-section" aria-labelledby="{{ $dialogId }}-submissions">
            <h3 id="{{ $dialogId }}-submissions">Student Submissions</h3>
            <details class="cvu-assignment-submission">
                <summary>
                    <img src="/staff-assets/21-1112.svg" alt=""> Documentation
                    @if($pendingLogs)<small class="cvu-assignment-pending">{{ $pendingLogs }} pending</small>@endif
                </summary>
                <div class="cvu-assignment-submission-body">
                    @if(isset($support['name']))
                        <article><a href="{{ route('staff.community.record', $assignment) }}">{{ $support['name'] }}</a></article>
                    @endif
                    @forelse($logs as $log)
                        <article>
                            <strong>{{ $log->time_in?->format('M j, Y g:i A') ?? 'Undated service log' }}</strong>
                            <small>{{ Str::headline($log->status) }}</small>
                            <div class="cvu-assignment-evidence">
                                @foreach(['in' => 'Time In', 'out' => 'Time Out'] as $side => $label)
                                    <div>
                                        @if($log->{'photo_'.$side})
                                            <a href="{{ url('/staff/attendance/'.$log->id.'/evidence/'.$side) }}?preview=1" target="_blank" rel="noopener">{{ $label }} photo</a>
                                        @endif
                                        @include('workspace.community-log-location', ['time' => $log->{'time_'.$side}, 'location' => $side === 'in' ? $log->check_in_location : $log->check_out_location])
                                    </div>
                                @endforeach
                                @if($log->status === 'pending' && $log->time_out)
                                    <a href="#service-log-{{ $log->id }}" data-close>Review log</a>
                                @endif
                            </div>
                        </article>
                    @empty
                        @unless(isset($support['name']))<p>No documentation submitted.</p>@endunless
                    @endforelse
                </div>
            </details>
            <details class="cvu-assignment-submission">
                <summary>
                    <img src="/staff-assets/21-1112.svg" alt=""> Duty Journal
                    @if($latestJournal)<small class="cvu-assignment-submitted">Module {{ $latestJournal->module }} {{ $latestJournal->status === 'pending' ? 'submitted' : $latestJournal->status }}</small>@endif
                </summary>
                <div class="cvu-assignment-submission-body">
                    @forelse($journals as $journal)
                        <article>
                            <strong>Module {{ $journal->module }}</strong>
                            <small>{{ Str::headline($journal->status) }}</small>
                            <p class="text-body">{{ $journal->answer }}</p>
                            @if($journal->status === 'pending')
                                <a href="#service-journal-{{ $journal->id }}" data-close>Review journal</a>
                            @endif
                        </article>
                    @empty
                        <p>No journal modules submitted.</p>
                    @endforelse
                </div>
            </details>
        </section>
        @if($assignment->status === 'active')
            <form class="cvu-assignment-complete" method="post" action="{{ url('/staff/assignments/'.$assignment->id.'/complete') }}">
                @csrf
                <button @disabled($completionHint) @if($completionHint) aria-describedby="{{ $dialogId }}-completion-hint" @endif>Mark Service Completed</button>
                @if($completionHint)<small id="{{ $dialogId }}-completion-hint">{{ $completionHint }}</small>@endif
            </form>
        @else
            <p class="cvu-assignment-complete">{{ Str::headline($assignment->status) }}</p>
        @endif
        <details class="cvu-assignment-feedback" @if(session('community_feedback_assignment') === $assignment->id || old('_dialog') === $dialogId) open @endif>
            <summary id="feedback-title-{{ $assignment->id }}">Feedback to Student</summary>
            @if($community['feedbackAvailable'])
                @include('workspace.service-feedback')
            @else
                <p class="muted">Community service feedback requires a database update.</p>
            @endif
        </details>
    </div>
</dialog>
