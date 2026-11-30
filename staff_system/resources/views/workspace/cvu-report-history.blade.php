@php
    $statuses = ['draft'=>'Draft','pending'=>'Submitted','awaiting_admin'=>'Under Admin Review',
        'needs_revision'=>'Returned for Revision','assistant_revision'=>'Returned to Assistant','approved'=>'Acknowledged','rejected'=>'Declined'];
@endphp
<form method="get" action="{{ $reportsUrl }}" class="cvu-panel cvu-report-history-filters" aria-label="Filter submitted reports">
    <input type="hidden" name="tab" value="history">
    <label>Report type
        <select><option>Overall Unit Report</option></select>
    </label>
    <label>Academic Year
        <select name="period" data-submit-on-change>
            <option value="">All Academic Years</option>
            @foreach($reportPeriods as $value => $label)
                <option value="{{ $value }}" @selected(request('period') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <select name="status" aria-label="Report status" data-submit-on-change>
        <option value="">All Statuses</option>
        @foreach($statuses as $key => $label)
            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <div class="cvu-record-search">
        <button type="submit" aria-label="Search reports"><img src="/staff-assets/21-1234.svg" alt=""></button>
        <input type="search" name="search" aria-label="Report title or ID" placeholder="Search reports…" value="{{ request()->string('search') }}">
    </div>
</form>

<section class="cvu-panel cvu-report-history" aria-labelledby="cvu-report-history-title">
    <div class="cvu-report-history-heading">
        <h2 id="cvu-report-history-title">Submitted reports</h2>
        <p class="cvu-record-muted">Track submissions and reviewer responses.</p>
    </div>
    <div class="cvu-record-table" role="region" aria-labelledby="cvu-report-history-title" tabindex="0">
        <table>
            <thead><tr><th scope="col">Report title</th><th scope="col">Report ID</th><th scope="col">Period</th><th scope="col">Submitted</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @forelse($reports as $report)
                    @php
                        $period = $report->reportingPeriodLabel();
                        $submitted = $cvuReportSubmissionDates->get('report:'.$report->id);
                        $submittedAt = $submitted ? Carbon\Carbon::parse($submitted) : ($report->status === 'draft' ? null : $report->created_at);
                    @endphp
                    <tr @class(['cvu-report-history-current' => $report->is($cvuHistoryReport)])>
                        <th scope="row">{{ $report->title }}</th>
                        <td>RPT-CVU-{{ str_pad($report->id, 4, '0', STR_PAD_LEFT) }}</td>
                        <td>
                            @if($period)
                                {{ $period }}
                            @else
                                {{ $report->semester }}<small>{{ $report->academic_year }}</small>
                            @endif
                        </td>
                        <td>
                            @if($submittedAt)<time datetime="{{ $submittedAt->toDateString() }}">{{ $submittedAt->format('M j, Y') }}</time>@else — @endif
                        </td>
                        <td><span class="cvu-record-status is-{{ $report->status }}">{{ $statuses[$report->status] ?? Str::headline($report->status) }}</span></td>
                        <td>
                            <a class="cvu-record-action" aria-label="View {{ $report->title }}"
                               @if($report->is($cvuHistoryReport)) aria-current="true" @endif
                               href="{{ request()->fullUrlWithQuery(['tab'=>'history','history_report'=>$report->id,'report'=>$report->id,'review'=>null]) }}">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="cvu-record-empty">No reports found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($reports->hasPages())
        <div class="cvu-record-footer">
            <nav aria-label="Report pages">
                @if($reports->previousPageUrl())<a href="{{ $reports->previousPageUrl() }}">Previous</a>@endif
                <span aria-current="page">Page {{ $reports->currentPage() }} of {{ $reports->lastPage() }}</span>
                @if($reports->nextPageUrl())<a href="{{ $reports->nextPageUrl() }}">Next</a>@endif
            </nav>
        </div>
    @endif
    @if($cvuHistoryReport)
        <section id="report-history-summary" class="cvu-report-history-summary" aria-label="Saved summary for {{ $cvuHistoryReport->title }}">
            <p class="cvu-report-history-summary-heading cvu-record-muted">Showing {{ $cvuHistoryReport->title }}</p>
            <div class="cvu-report-notes">
                <label>Unit Head summary
                    <textarea readonly rows="2">{{ $cvuHistoryReport->summary }}</textarea>
                </label>
                <label>Issues &amp; follow-up
                    <textarea readonly rows="2" placeholder="No follow-up recorded.">{{ $cvuHistoryReport->snapshot['unit_note'] ?? '' }}</textarea>
                </label>
            </div>
            <div class="cvu-report-actions">
                <a class="button outline" href="{{ route('staff.cvu-report.history-export', [$cvuHistoryReport, 'print']) }}" target="_blank" rel="noopener" title="Open the print view to save as PDF">Download PDF</a>
                <a class="button outline" href="{{ route('staff.cvu-report.history-export', [$cvuHistoryReport, 'csv']) }}" title="Download a CSV for Excel">Export Excel</a>
            </div>
        </section>
    @endif
</section>
