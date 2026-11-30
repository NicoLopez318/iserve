@php
    $reportUrl = url('/workspace/report/'.$item->id);
    $editing = in_array($item->status, ['draft', 'needs_revision'], true);
    $latestHandoff = $history->last(fn($entry) => in_array($entry->action, ['report.pending', 'report.awaiting_admin', 'report.assistant_revision'], true));
    $recipient = match ($latestHandoff->action ?? null) {
        'report.awaiting_admin' => 'Administrator',
        'report.pending', 'report.assistant_revision' => 'Assistant',
        default => match ($item->status) {
            'draft' => 'Not submitted',
            'awaiting_admin', 'approved', 'rejected' => 'Administrator',
            default => 'Assistant',
        },
    };
    $timelineLabels = [
        'report.draft' => 'Draft saved',
        'report.pending' => 'Submitted to Assistant',
        'report.awaiting_admin' => 'Forwarded to Administrator',
        'report.review_started' => 'Admin review started',
        'report.needs_revision' => 'Returned for revision',
        'report.assistant_revision' => 'Returned to Assistant',
        'report.approved' => 'Acknowledged',
        'report.rejected' => 'Declined',
    ];
@endphp
<dialog id="report-review" class="cvu-report-details" open data-auto-open aria-labelledby="cvu-report-details-title">
    <a class="close-dialog" href="{{ request()->fullUrlWithoutQuery(['review','report']) }}" aria-label="Close submission details">×</a>
    <h2 id="cvu-report-details-title" tabindex="-1" autofocus>Submission Details</h2>
    <h3 class="cvu-report-details-name">{{ $item->title }}</h3>

    <dl class="cvu-report-details-meta">
        <div><dt>Report ID</dt><dd>RPT-CVU-{{ str_pad($item->id, 4, '0', STR_PAD_LEFT) }}</dd></div>
        <div><dt>Reporting Period</dt><dd>{{ $item->reportingPeriodLabel() ?? $item->semester.' · '.$item->academic_year }}</dd></div>
        <div class="full"><dt>Submitted by</dt><dd>Unit Head · Character &amp; Values</dd></div>
        <div class="full"><dt>Recipient</dt><dd>{{ $recipient }}</dd></div>
    </dl>

    <section class="cvu-report-details-feedback" aria-labelledby="cvu-report-feedback-title">
        <h3 id="cvu-report-feedback-title">Reviewer feedback</h3>
        <p class="cvu-report-feedback-text">{{ $item->review_note ?: 'No reviewer feedback yet.' }}</p>
        @if(filled($item->review_note) && $item->reviewer)
            <p class="cvu-report-feedback-author">{{ $item->reviewer->name }}</p>
        @endif
    </section>

    <section class="cvu-report-details-files" aria-labelledby="cvu-report-files-title">
        <h3 id="cvu-report-files-title">Attached report files</h3>
        @forelse($item->snapshot['files'] ?? [] as $index => $file)
            <a href="{{ $reportUrl.'/file/'.$index }}" class="cvu-report-details-file" aria-label="Download {{ $file['name'] }}">
                <span class="cvu-report-attachment-icon" aria-hidden="true">📎︎</span>
                <span class="cvu-report-details-filename">{{ $file['name'] }}</span>
                <span class="cvu-report-details-download" aria-hidden="true">↓</span>
            </a>
        @empty
            <p class="cvu-record-muted">No supporting files attached.</p>
        @endforelse
    </section>

    <section class="cvu-report-details-history" aria-labelledby="cvu-report-timeline-title">
        <h3 id="cvu-report-timeline-title">Submission timeline</h3>
        <ol>
            @forelse($history as $entry)
                @php($recordedAt = Carbon\Carbon::parse($entry->created_at))
                <li>
                    <time datetime="{{ $recordedAt->toIso8601String() }}">{{ $recordedAt->format('M j · g:i A') }}</time>
                    <span>{{ $timelineLabels[$entry->action] ?? Str::headline(Str::after($entry->action, 'report.')) }}</span>
                </li>
            @empty
                <li><time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->format('M j · g:i A') }}</time><span>Report created</span></li>
            @endforelse
        </ol>
    </section>

    <footer class="cvu-report-details-footer">
        <div class="cvu-report-details-actions">
            <a class="cvu-review-action" href="{{ $reportUrl.($editing ? '#report-edit' : '') }}">
                {{ match ($item->status) { 'draft' => 'Edit Draft', 'needs_revision' => 'Revise Report', default => 'Full Report' } }}
            </a>
            <a class="cvu-review-action cvu-review-primary" href="{{ route('staff.cvu-report.history-export', [$item, 'print']) }}" target="_blank" rel="noopener" title="Open the print view to save as PDF">Download PDF</a>
        </div>
        @if($editing)<p>Revisions create a new version and preserve submission history.</p>@endif
    </footer>
</dialog>
