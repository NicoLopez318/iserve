@php
    $details = $item->details ?? [];
    $applicant = $details['applicant'] ?? [];
    $student = $item->user;
    $date = $details['appointment_date'] ?? '';
    $time = $details['schedule'] ?? '';
    $requested = $date ? strtotime(trim($date.' '.$time)) : false;
    $programYear = implode(' · ', array_filter([$applicant['course'] ?? $student->course, $applicant['year_level'] ?? $student->year_level]));
    $actions = $item->reviewActions(auth()->user());
    $canReschedule = $actions && empty($details['archived']);
    $status = $item->clearanceAppointmentStatus();
    $remarks = old('review_note', $item->review_note);
    $appointmentUrl = route('staff.clearance.appointment', $item);
    $showReschedule = $canReschedule && request('panel') === 'reschedule' && session('clearance_appointment_saved') !== $item->id;
@endphp
<section class="cvu-case-review cvu-clearance-review">
    <h2 id="cvu-clearance-review-title" tabindex="-1" autofocus>Selected Item Details</h2>
    @if(session('success'))<p class="notice" role="status">{{ session('success') }}</p>@endif
    <dl class="cvu-case-facts cvu-clearance-facts">
        <div class="cvu-fact-wide"><dt>Ticket Number</dt><dd>{{ $item->ticket }}</dd></div>
        <div><dt>Student Name</dt><dd>{{ $applicant['name'] ?? $student->name }}</dd></div>
        <div><dt>Student ID</dt><dd>{{ ($applicant['student_id'] ?? $student->student_id) ?: '—' }}</dd></div>
        <div><dt>Requested</dt><dd>{{ $requested === false ? '—' : date($time ? 'M j, Y, g:i A' : 'M j, Y', $requested) }}</dd></div>
        <div><dt>Program / Year</dt><dd>{{ $programYear ?: '—' }}</dd></div>
    </dl>

    <div class="cvu-clearance-appointment-actions">
        <form method="post" action="{{ $appointmentUrl }}" data-server-restored>
            @csrf
            <button type="submit" name="action" value="confirm" class="cvu-review-action cvu-review-primary" @disabled(!$canConfirmSelectedClearance)>
                {{ $status === 'confirmed' ? 'Appointment Confirmed' : 'Confirm Appointment' }}
            </button>
        </form>
        @if($canReschedule)
            <a class="cvu-review-action" href="{{ $showReschedule ? request()->fullUrlWithoutQuery(['panel']) : request()->fullUrlWithQuery(['panel'=>'reschedule']) }}">{{ $showReschedule ? 'Close Schedule' : 'Reschedule' }}</a>
        @else
            <button type="button" class="cvu-review-action" disabled>Reschedule</button>
        @endif
    </div>

    @if($showReschedule)
        @php
            $availableSlots = collect($slots)->filter(function ($slot) use ($clearanceBookings, $date, $time) {
                $key = $slot['date'].' '.$slot['start'];
                return ($slot['open'] ?? false) && $key !== $date.' '.$time
                    && $clearanceBookings->get($key, 0) < $slot['capacity'] && strtotime($key) > now()->timestamp;
            })->sortKeys();
        @endphp
        <form method="post" action="{{ $appointmentUrl }}" class="cvu-clearance-reschedule" data-server-restored>
            @csrf
            <label>New Appointment
                <select name="slot" required @disabled($availableSlots->isEmpty())>
                    <option value="">Select an available slot</option>
                    @foreach($availableSlots as $slot)
                        @php($key = $slot['date'].' '.$slot['start'])
                        <option value="{{ $key }}" @selected(old('slot') === $key)>{{ date('M j, Y · g:i A', strtotime($key)) }}</option>
                    @endforeach
                </select>
            </label>
            @if($availableSlots->isEmpty())
                <p>No other appointment slots are available.</p>
                <a href="{{ url('/workspace/clearance?tab=availability') }}">Open Availability</a>
            @else
                <button type="submit" name="action" value="reschedule" class="cvu-review-action cvu-review-primary">Save New Appointment</button>
            @endif
        </form>
    @endif

    @foreach(['action','slot','workflow','review_note','identity_verified','hymn_completed'] as $field)
        @error($field)<p class="cvu-case-error" role="alert">{{ $message }}</p>@enderror
    @endforeach
    <form method="post" action="{{ url('/staff/requests/'.$item->id) }}" class="cvu-clearance-review-form" data-server-restored>
        @csrf
        <h3>Unit clearance review</h3>
        @foreach(['identity_verified'=>'Student identity verified','hymn_completed'=>'UCU Hymn requirement completed'] as $field => $label)
            <label class="cvu-clearance-check">
                <input type="hidden" name="{{ $field }}" value="0">
                <input type="checkbox" name="{{ $field }}" value="1" @checked((bool)old($field,$details[$field]??false)) @disabled(!$actions)>
                <span>{{ $label }}</span>
            </label>
        @endforeach
        <label class="cvu-clearance-remarks">Unit Head Remarks
            <textarea name="review_note" required minlength="5" maxlength="3000" rows="2" @readonly(!$actions)
                placeholder="Write your remarks here…">{{ is_string($remarks) ? $remarks : '' }}</textarea>
        </label>
        <div class="cvu-clearance-completion">
            @if(isset($actions['unit_approved']))
                <button class="cvu-review-action cvu-review-primary" type="submit" name="status" value="unit_approved">Complete</button>
                <small>Complete the required checks to submit for approval.</small>
            @elseif($item->status === 'approved')
                <a class="cvu-review-action" href="{{ url('/workspace/request/'.$item->id.'/slip') }}" target="_blank" rel="noopener">Print Slip</a>
            @else
                <small>{{ App\Models\ServiceRequest::CLEARANCE_APPOINTMENT_STATUSES[$status] }}</small>
            @endif
        </div>
        <details class="cvu-clearance-other-actions">
            <summary>Other review actions</summary>
            <a href="{{ url('/workspace/community').'?check_student='.$item->user_id.'#pending-service' }}">Check Pending Community Service</a>
            @if($actions)
                <div class="cvu-clearance-secondary-buttons">
                    <button type="submit" class="cvu-review-action" formaction="{{ url('/workspace/request/'.$item->id.'/note') }}">Save Review</button>
                    @if(isset($actions['needs_revision']))
                        <button type="submit" class="cvu-review-action" name="status" value="needs_revision">Request Info</button>
                    @endif
                    @if(isset($actions['rejected']))
                        <button type="submit" class="cvu-review-action" name="status" value="rejected">Reject</button>
                    @endif
                </div>
            @endif
        </details>
    </form>
    @if($item->files)
        @include('workspace.cvu-case-attachments', ['evidenceTitle'=>'Supporting Files','evidenceEmpty'=>'No files attached.'])
    @endif
    @if($history->isNotEmpty())
        @include('workspace.review-history', ['showSubmitter'=>true])
    @endif
</section>
