@extends('workspace.layout')

@section('content')
@php
    $offense = old('offense', $fields['offense'] ?? ($complaint ? 'Complaint '.$complaint->ticket : ''));
    $severity = old('severity', $fields['severity'] ?? '');
    $studentInfo = implode(' · ', array_filter([$student?->course, $student?->year_level]));
@endphp
<div class="cvu-assignment-layout">
    <form action="{{ url('/workspace/assignments') }}" method="post" enctype="multipart/form-data" class="cvu-assign-form" data-assignment-form>
        @csrf
        <input type="hidden" name="assignment_page" value="1">
        <input type="hidden" name="draft_id" value="{{ $draft['id'] ?? '' }}">
        <div class="cvu-panel cvu-assign-card">
            <span class="cvu-assign-source">Source {{ $complaint || str_starts_with($offense ?? '', 'Complaint ') ? '· Complaint' : '· Manual Entry' }}</span>
            <section class="cvu-assign-section" aria-labelledby="assign-student-title">
                <h2 id="assign-student-title">Student Information</h2>
                <div class="cvu-assign-lookup">
                    <label for="assignment-student-number">Student ID</label>
                    <input id="assignment-student-number" name="student_number" maxlength="120" required autocomplete="off"
                        value="{{ old('student_number', $fields['student_number'] ?? '') }}" placeholder="Enter student ID">
                    <button type="button" data-assignment-find="{{ route('staff.community.student') }}">Find Student</button>
                </div>
                <div class="cvu-assign-match" data-assignment-match @unless($student) hidden @endunless>
                    <div><strong data-student-name>{{ $student?->name }}</strong><small data-student-info>{{ $studentInfo }}</small></div>
                    <span><span aria-hidden="true">✓</span> Student Matched</span>
                </div>
                <p class="cvu-assign-lookup-status" role="status"></p>
            </section>
            <section class="cvu-assign-section cvu-assign-violation" aria-labelledby="assignment-violation-title">
                <h2 id="assignment-violation-title">Violation and decision</h2>
                <div class="cvu-assign-grid">
                    <label>Violation / Case Reference
                        <input name="offense" maxlength="200" required value="{{ $offense }}" placeholder="Enter violation or reference">
                    </label>
                    <label>Violation Category
                        <select name="severity" data-community-hours required>
                            <option value="">Select Category</option>
                            @foreach(['Minor', 'Major'] as $category)
                                <option @selected($severity === $category) data-min-hours="{{ $communityHourLimits[$category]['min'] ?? 1 }}"
                                    data-max-hours="{{ $communityHourLimits[$category]['max'] ?? 500 }}">{{ $category }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="full">Decision / service requirement
                        <textarea name="decision" rows="2" maxlength="1000" placeholder="Record the approved community service requirement">{{ old('decision', $fields['decision'] ?? '') }}</textarea>
                    </label>
                </div>
                <div class="cvu-assign-upload">
                    <label for="assignment-support">Supporting record <span>(Optional)</span></label>
                    <div class="cvu-assign-file-target">
                        <input type="file" id="assignment-support" name="supporting_record" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="assignment-upload-hint">
                        <div><strong>Choose file</strong> or drag and drop</div>
                        <small id="assignment-upload-hint">PDF, JPG or PNG, up to 10 MB</small>
                        <small data-assignment-file>{{ $draft['support']['name'] ?? '' }}</small>
                    </div>
                </div>
            </section>
            <section class="cvu-assign-section" aria-labelledby="assignment-service-title">
                <h2 id="assignment-service-title">Service assignment</h2>
                <div class="cvu-assign-grid">
                    <label>Required hours
                        <input type="number" name="required_hours" min="1" max="500" required aria-describedby="assignment-hour-range" value="{{ old('required_hours', $fields['required_hours'] ?? '') }}">
                        <small id="assignment-hour-range" aria-live="polite"></small>
                    </label>
                    <label>Deployment
                        <input name="department" maxlength="120" required value="{{ old('department', $fields['department'] ?? '') }}" placeholder="Enter department">
                    </label>
                    <label>Supervisor
                        <input name="supervisor" maxlength="120" required value="{{ old('supervisor', $fields['supervisor'] ?? '') }}" placeholder="Supervisor name">
                    </label>
                    <div class="cvu-assign-schedule full">
                        @foreach(['start_date' => ['Start Date','date'], 'target_date' => ['Target completion date','date'], 'duty_start' => ['Duty Start','time'], 'duty_end' => ['Duty End','time']] as $field => [$label,$type])
                            <label>{{ $label }}
                                <input type="{{ $type }}" name="{{ $field }}" required value="{{ old($field, $fields[$field] ?? '') }}">
                            </label>
                        @endforeach
                    </div>
                    <label class="full">Instructions for the student
                        <textarea name="note" rows="2" maxlength="3000" placeholder="Describe tasks and reporting instructions">{{ old('note', $fields['note'] ?? '') }}</textarea>
                    </label>
                </div>
            </section>
        </div>
        <div class="cvu-assign-actions">
            <a href="{{ url('/workspace/community') }}">Cancel</a>
            <button type="submit" class="outline" formaction="{{ url('/workspace/drafts/assignment') }}" formnovalidate>Save Draft</button>
            <button type="submit">Assign Student</button>
        </div>
    </form>
    <aside class="cvu-panel cvu-assign-help" aria-labelledby="assignment-complaint-title">
        <h2 id="assignment-complaint-title">Assignments from complaints</h2>
        <p>Start from an approved complaint to carry its case reference into this form.</p>
        <ol>
            <li><strong>Finalize the complaint decision</strong><small>Review the case in Complaints &amp; Concerns.</small></li>
            <li><strong>Open the case from Community Service</strong><small>Select New Case, then Assign.</small></li>
            <li><strong>Complete the service assignment</strong><small>Find the student, then set the hours, deployment, and schedule.</small></li>
        </ol>
        <a class="cvu-record-action cvu-community-outline" href="{{ url('/workspace/complaints') }}">Open Complaints &amp; Concerns</a>
    </aside>
</div>
@endsection
