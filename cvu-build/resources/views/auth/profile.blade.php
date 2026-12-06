@extends('layouts.blue')
@section('title','Profile Setup · iServe')
@section('content')
<div class="center-page"><h1>Profile Setup</h1><section class="blue-card">@include('components.flash')<x-required-note /><form action="/profile" method="post" enctype="multipart/form-data">@csrf
<label><span>Account Type <x-required-mark /></span><select name="account_type" id="account-type" required>@foreach(['student'=>'Student','employee'=>'Employee','guardian'=>'Guardian'] as $v=>$l)<option value="{{ $v }}" @selected(old('account_type',auth()->user()->account_type)===$v)>{{ $l }}</option>@endforeach</select></label>
<h2>Full Name</h2><p>Enter your name in this order: Last Name, First Name, Middle Initial (if applicable), and optional Suffix.</p>
<div class="form-grid name-fields">
    <label><span>Last Name <x-required-mark /></span><input name="last_name" value="{{ old('last_name',$nameParts['last_name']??'') }}" autocomplete="family-name" maxlength="80" data-uppercase required></label>
    <label><span>First Name <x-required-mark /></span><input name="first_name" value="{{ old('first_name',$nameParts['first_name']??'') }}" autocomplete="given-name" maxlength="80" data-uppercase required></label>
    <label><span>Middle Initial <small>(optional)</small></span><input name="middle_initial" value="{{ old('middle_initial',$nameParts['middle_initial']??'') }}" autocomplete="additional-name" maxlength="10" placeholder="e.g. M" data-uppercase></label>
    <label><span>Suffix <small>(optional)</small></span><input name="suffix" value="{{ old('suffix',$nameParts['suffix']??'') }}" autocomplete="honorific-suffix" maxlength="20" placeholder="e.g. Jr." data-uppercase></label>
</div>
<div data-account="student">
    <label><span>Student ID <x-required-mark /></span><input name="student_id" value="{{ old('student_id',auth()->user()->student_id) }}" data-uppercase required></label>
    <label>Course
        <span>Course <x-required-mark /></span><select name="course" id="profile-course" required>
            <option value="">Select course</option>
            @foreach($courses as $course)
                <option value="{{ $course }}" @selected($selectedCourse === $course)>{{ mb_strtoupper($course) }}</option>
            @endforeach
            <option value="__other__" @selected($selectedCourse === '__other__')>Other</option>
        </select>
        <small>Select your course from the list. Choose Other if it is not listed.</small>
    </label>
    <div id="profile-other-course" @if($selectedCourse !== '__other__') hidden @endif>
        <label><span>Course name <x-required-mark /></span><input name="other_course" value="{{ old('other_course') }}" maxlength="100" data-uppercase @disabled($selectedCourse !== '__other__') @required($selectedCourse === '__other__')></label>
    </div>
    <label><span>Year Level <x-required-mark /></span><select name="year_level" required><option value="">Select year level</option>@foreach(['1st Year','2nd Year','3rd Year','4th Year'] as $year)<option @selected(old('year_level',auth()->user()->year_level)===$year)>{{ $year }}</option>@endforeach</select></label>
    <label><span>Enrollment Form @if($requiresEnrollmentForm)<x-required-mark />@endif</span><small>Required to verify that you are a bonafide UCU student.</small><input id="profile-enrollment-form" type="file" name="enrollment_form" data-upload-label="Enrollment Form" data-enrollment-present="{{ filled($enrollmentForm['path']??null)&&($enrollmentForm['status']??null)!=='rejected' ? 'true' : 'false' }}" data-max-mb="5" accept=".pdf,.jpg,.jpeg,.png" @required($requiresEnrollmentForm)>@if(($enrollmentForm['status']??null)==='rejected'&&filled($enrollmentForm['review_note']??null))<small>Admin note: {{ $enrollmentForm['review_note'] }}</small>@endif @if($enrollmentForm['name']??null)<small>Current file: {{ $enrollmentForm['name'] }}. Upload a new file to replace it.</small>@endif</label>
</div>
<div data-account="employee"><label><span>Employee ID <x-required-mark /></span><input name="employee_id" value="{{ old('employee_id',auth()->user()->employee_id) }}" data-uppercase required></label><label><span>College / Office <x-required-mark /></span><input name="office" value="{{ old('office',auth()->user()->office) }}" data-uppercase required></label></div>
<div data-account="guardian"><label><span>Student Full Name <x-required-mark /></span><input name="ward_name" value="{{ old('ward_name',auth()->user()->ward_name) }}" data-uppercase required></label><label><span>Student ID <x-required-mark /></span><input name="ward_student_id" value="{{ old('ward_student_id',auth()->user()->ward_student_id) }}" data-uppercase required></label></div><label>Contact Number <small>(optional)</small><input name="phone" value="{{ old('phone',auth()->user()->phone) }}"></label><label>Profile Photo <small>(optional)</small><input type="file" name="avatar" data-max-mb="2" accept="image/jpeg,image/png"></label><button class="btn orange full">Save and Continue</button></form></section></div>
@endsection


