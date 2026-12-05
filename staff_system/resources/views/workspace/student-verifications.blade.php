<section class="panel student-verification-page" aria-labelledby="student-verification-title">
    <div class="section-heading">
        <div>
            <h2 id="student-verification-title">Bonafide Student Verification</h2>
            <p class="muted">Review Enrollment Forms submitted by UCU students.</p>
        </div>
        <strong>{{ $studentVerifications->count() }} pending</strong>
    </div>

    <div class="student-verification-layout">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Student</th><th>Student ID</th><th>Course</th><th>Action</th></tr></thead>
                <tbody>
                @forelse($studentVerifications as $student)
                    <tr>
                        <td>{{ $student->name }}</td>
                        <td>{{ $student->student_id ?: '—' }}</td>
                        <td>{{ $student->course ?: '—' }}</td>
                        <td><a class="button outline" href="{{ request()->fullUrlWithQuery(['review'=>$student->id]) }}">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">No Enrollment Forms are awaiting verification.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if($selectedStudentVerification)
            @php($file = $selectedStudentVerification->preferences['enrollment_form'] ?? [])
            <aside class="student-verification-card">
                <h3>{{ $selectedStudentVerification->name }}</h3>
                <dl class="details-list">
                    <div><dt>Student ID</dt><dd>{{ $selectedStudentVerification->student_id ?: '—' }}</dd></div>
                    <div><dt>Course / Year</dt><dd>{{ $selectedStudentVerification->course ?: '—' }} · {{ $selectedStudentVerification->year_level ?: '—' }}</dd></div>
                    <div><dt>Submitted File</dt><dd>{{ $file['name'] ?? 'Enrollment Form' }}</dd></div>
                </dl>
                <a class="button outline" href="{{ route('staff.student-verification.file', ['user'=>$selectedStudentVerification]) }}" target="_blank" rel="noopener">Preview Enrollment Form</a>
                <form method="post" action="{{ route('staff.student-verification.review', ['user'=>$selectedStudentVerification]) }}">
                    @csrf
                    <label class="field">Reviewer Note<textarea name="review_note" rows="3" maxlength="3000" placeholder="Add a note for the student">{{ old('review_note') }}</textarea></label>
                    <div class="actions">
                        <button name="status" value="rejected" class="outline">Request Resubmission</button>
                        <button name="status" value="approved">Approve Bonafide Student</button>
                    </div>
                </form>
            </aside>
        @endif
    </div>
</section>
