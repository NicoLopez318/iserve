@php
    $reportsUrl = url('/workspace/reports');
@endphp
<div class="cvu-reports cvu-record-list">
    <section class="cvu-stat-grid" aria-label="Report summary">
        @foreach($design['cards'] as $card)
            <div class="cvu-stat">
                <span class="cvu-stat-icon"><img src="/staff-assets/{{ $card['icon'] }}" alt=""></span>
                <div><strong>{{ $card['value'] }}</strong><span>{{ $card['label'] === 'Acknowledge' ? 'Acknowledged' : $card['label'] }}</span></div>
            </div>
        @endforeach
    </section>
    <nav class="cvu-clearance-tabs cvu-report-tabs" aria-label="Reports workspace">
        <a href="{{ $reportsUrl }}" @unless($cvuReportHistory) aria-current="page" @endunless>Create Report</a>
        <a href="{{ $reportsUrl }}?tab=history" @if($cvuReportHistory) aria-current="page" @endif>Submission History</a>
    </nav>

    @if($cvuReportHistory)
        @include('workspace.cvu-report-history')
    @else
        @php
            $from = $cvuReportPreview['date_from'];
            $to = $cvuReportPreview['date_to'];
            $settings = $cvuReportPreview['settings'];
            $academicYear = old('academic_year', $settings['academic_year'] ?? '');
            $semester = old('semester', $settings['semester'] ?? '');
            $reportMonth = \App\Models\Report::reportingMonth($from, $to);
            $defaultTitle = $reportMonth ? Carbon\Carbon::parse($from)->format('F Y').' - Overall Unit Report' : 'Overall Unit Report';
            $reportErrors = $errors->any() && old('_dialog') === 'cvu-submit-report';
        @endphp
        <form method="post" action="{{ $reportsUrl }}" enctype="multipart/form-data" class="cvu-report-compose">
            @csrf
            <input type="hidden" name="report_workspace" value="1">
            <div class="cvu-panel cvu-report-parameters">
                <label>Report type
                    <select aria-label="Report type"><option>Overall Unit Report</option></select>
                </label>
                <fieldset>
                    <legend>Reporting period</legend>
                    <div class="cvu-report-dates">
                        <input type="date" name="date_from" required aria-label="Period start" value="{{ old('date_from',$from) }}">
                        <span>to</span>
                        <input type="date" name="date_to" required aria-label="Period end" value="{{ old('date_to',$to) }}">
                    </div>
                </fieldset>
                <button type="submit" formaction="{{ route('staff.cvu-report.preview','preview') }}" formnovalidate>Generate Preview</button>
            </div>

            <section class="cvu-panel cvu-report-preview" aria-labelledby="cvu-report-preview-title">
                <h2 id="cvu-report-preview-title">Report preview</h2>
                <p class="cvu-record-muted cvu-report-period">
                    {{ Carbon\Carbon::parse($from)->format('M j, Y') }} – {{ Carbon\Carbon::parse($to)->format('M j, Y') }}
                    @if($semester) · {{ $semester }}@endif
                </p>
                @include('workspace.cvu-report-activity', ['activity'=>$cvuReportPreview['activity']])
                <p class="cvu-record-muted cvu-report-period">Activity reflects the selected dates. Pending work is measured at period end.</p>
                <div class="cvu-report-notes">
                    <label>Unit Head summary
                        <textarea name="summary" required minlength="30" maxlength="5000" rows="2" placeholder="Summarize the unit’s activity for this period">{{ old('summary') }}</textarea>
                    </label>
                    <label>Issues &amp; follow-up
                        <textarea name="unit_note" maxlength="3000" rows="2" placeholder="Record outstanding issues and follow-up actions">{{ old('unit_note') }}</textarea>
                    </label>
                </div>
                <div class="cvu-report-actions">
                    <button type="submit" class="outline" formaction="{{ route('staff.cvu-report.preview','print') }}" formtarget="_blank" formnovalidate>Save as PDF</button>
                    <button type="submit" class="outline" formaction="{{ route('staff.cvu-report.preview','csv') }}" formtarget="_blank" formnovalidate title="Download a CSV for Excel">Export Excel</button>
                    <button type="button" data-dialog="cvu-submit-report" data-report-proceed>Proceed Submission</button>
                </div>
            </section>
            <dialog id="cvu-submit-report" class="cvu-report-submission" aria-labelledby="cvu-submit-report-title" @if($reportErrors) open data-auto-open @endif>
                <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
                <h2 id="cvu-submit-report-title" tabindex="-1" autofocus>Submission Details</h2>
                @if($reportErrors)
                    <div class="errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
                @endif
                <div class="cvu-report-submission-fields">
                    <label class="cvu-report-id">Report ID<input readonly value="Assigned when saved"></label>
                    <label>Report Title<input name="title" maxlength="150" required value="{{ old('title', $defaultTitle) }}"></label>
                    <label>Prepared by<input readonly value="Unit Head - Character and Values"></label>
                    <details class="cvu-report-term" @if(!$academicYear || !$semester || ($reportErrors && $errors->hasAny(['academic_year','semester']))) open @endif>
                        <summary>Reporting term</summary>
                        <div>
                            <label>Academic Year<input name="academic_year" maxlength="30" required placeholder="2026–2027" value="{{ $academicYear }}"></label>
                            <label>Semester
                                <select name="semester" required>
                                    <option value="">Select semester</option>
                                    @foreach(['1st Semester','2nd Semester','Summer'] as $option)
                                        <option @selected($semester === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                    </details>
                    <label>Optional Message
                        <textarea name="submission_message" maxlength="3000" rows="3" placeholder="Add note for the recipient (optional)...">{{ old('submission_message') }}</textarea>
                    </label>
                    <label class="cvu-report-attachment" data-report-attachment>
                        Attach Supporting File
                        <span class="cvu-report-attachment-picker">
                            <input type="file" name="attachments[]" multiple accept=".pdf,.png,.jpg,.jpeg,.xlsx,.csv,.docx">
                            <span class="cvu-report-attachment-icon" aria-hidden="true">📎︎</span>
                            <span data-attachment-name aria-live="polite">Attach</span>
                            <small data-attachment-size>(0 KB)</small>
                        </span>
                    </label>
                </div>
                <div class="cvu-report-submission-actions">
                    <button type="submit" class="outline" name="draft" value="1">Save Draft</button>
                    <button type="submit" name="draft" value="0">Submit Report</button>
                </div>
                <p class="cvu-report-submission-note">Submission records the report version and recipients.</p>
            </dialog>
        </form>
    @endif
</div>
