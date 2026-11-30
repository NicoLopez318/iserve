@php
    $draft = $draft ?? null;
    $dialogId = $draft ? 'event-'.$draft->id : 'create-event';
    $metadata = $draft?->metadata ?? [];
    $errorsForForm = $errors->getBag('seminarForm');
    $restore = old('_dialog') === $dialogId && $errorsForForm->any();
    $value = static function (string $field, $fallback = '') use ($restore) {
        $content = $restore ? old($field, $fallback) : $fallback;
        return is_scalar($content) ? $content : '';
    };
    $currentCourse = $metadata['courses'][0] ?? null;
    $courses = $students->pluck('course')->push($currentCourse)->filter()->unique()->sort();
@endphp
<dialog id="{{ $dialogId }}" class="cvu-seminar-form-dialog" aria-labelledby="{{ $dialogId }}-title" @if($restore) open data-auto-open @endif>
    <button type="button" class="close-dialog" data-close aria-label="Close">×</button>
    <h2 id="{{ $dialogId }}-title" tabindex="-1" autofocus>{{ $draft ? 'Edit Seminar Draft' : 'Create Seminar' }}</h2>
    <p class="cvu-seminar-form-description">Set up the seminar, participant eligibility, and portal registration.</p>
    <form method="post" action="{{ $draft ? url('/workspace/event/'.$draft->id) : url('/workspace/seminars') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="seminar_form" value="1">
        @if($restore)
            <div class="errors" role="alert">
                @foreach($errorsForForm->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        <div class="cvu-seminar-form-grid">
            <label>Seminar Title
                <input name="title" maxlength="150" required value="{{ $value('title', $draft?->title) }}" placeholder="Enter seminar title">
            </label>
            <label>Seminar Category
                <select name="category">
                    <option value="">Select category</option>
                    @foreach(App\Models\Event::SEMINAR_CATEGORIES as $category)
                        <option @selected($value('category', $metadata['category'] ?? '') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </label>
            <label>Description
                <textarea name="description" rows="3" maxlength="3000" required placeholder="Describe the seminar objectives and content">{{ $value('description',$draft?->description) }}</textarea>
            </label>
            <label>Date
                <input class="cvu-seminar-date" type="date" name="seminar_date" required value="{{ $value('seminar_date',$draft?->starts_at?->format('Y-m-d')) }}">
            </label>
            <label>Start Time
                <input type="time" name="start_time" required value="{{ $value('start_time',$draft?->starts_at?->format('H:i')) }}">
            </label>
            <label>End Time
                <input type="time" name="end_time" required value="{{ $value('end_time',$draft?->ends_at?->format('H:i')) }}">
            </label>
            <label>Venue
                <input name="venue" maxlength="120" required value="{{ $value('venue',$draft?->venue) }}" placeholder="Enter venue">
            </label>
            <label>Participant Capacity
                <input type="number" name="capacity" min="1" max="5000" required value="{{ $value('capacity',$draft?->capacity) }}" placeholder="Maximum participants">
            </label>
            <label>Registration Deadline
                <input type="date" name="deadline" value="{{ $value('deadline',$metadata['deadline'] ?? '') }}">
            </label>
            <label>Target Audience
                <input name="target_audience" maxlength="150" value="{{ $value('target_audience',$metadata['target_audience'] ?? '') }}" placeholder="Enter audience">
            </label>
            <label>Attendance Requirement
                <select name="attendance_requirement">
                    <option value="required" @selected($value('attendance_requirement',$metadata['attendance_requirement'] ?? 'required') === 'required')>Required</option>
                    <option value="optional" @selected($value('attendance_requirement',$metadata['attendance_requirement'] ?? 'required') === 'optional')>Optional</option>
                </select>
            </label>
            <label>Eligible Courses
                <select name="course">
                    <option value="">All Courses</option>
                    @foreach($courses as $course)
                        <option @selected($value('course',$currentCourse) === $course)>{{ $course }}</option>
                    @endforeach
                </select>
            </label>
            <label>Eligible Year Levels
                <select name="year">
                    <option value="">All Year Levels</option>
                    @foreach(App\Models\Event::SEMINAR_YEARS as $year)
                        <option @selected($value('year',$metadata['years'][0] ?? '') === $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <div class="full cvu-seminar-material">
                <label for="{{ $dialogId }}-material">Supporting Material</label>
                <div class="cvu-assign-file-target" data-seminar-material>
                    <input type="file" id="{{ $dialogId }}-material" name="supporting_material" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="{{ $dialogId }}-material-hint">
                    <span class="cvu-seminar-upload-icon" aria-hidden="true">↑</span>
                    <div>
                        <strong>Choose file</strong> or drag and drop
                        <small id="{{ $dialogId }}-material-hint">PDF, JPG or PNG, up to 10 MB</small>
                        <small data-seminar-filename></small>
                    </div>
                </div>
                @if(isset($metadata['material']['name']))
                    <a class="cvu-seminar-existing-material" href="{{ route('staff.seminars.material',$draft) }}">{{ $metadata['material']['name'] }}</a>
                @endif
            </div>
        </div>
        <div class="cvu-seminar-form-actions">
            <button type="button" class="outline" data-close>Cancel</button>
            <button type="submit" class="outline" name="publication" value="draft">Save as Draft</button>
            <button type="submit" name="publication" value="published">{{ $draft ? 'Publish Seminar' : 'Create & Publish' }}</button>
        </div>
    </form>
</dialog>
