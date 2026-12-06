@extends('layouts.blue')
@section('title', 'Edit Activity Proposal · iServe')

@section('content')
<div class="center-page wide-form">
    <h1>Edit Activity Proposal</h1>
    <section class="blue-card proposal-editor">
        @include('components.flash')
        <h2>{{ $proposal->details['title'] ?? $proposal->ticket }}</h2>
        <p>{{ $proposal->ticket }} · {{ str($proposal->status)->headline() }}</p>
        @if($proposal->status === 'needs_revision')
            <div class="notice">
                <strong>The SLU returned this proposal for revision.</strong>
                @if($proposal->review_note)<p class="pre-wrap">{{ $proposal->review_note }}</p>@endif
                <p>Save your changes, then <a href="{{ url('/requests/'.$proposal->id) }}">open the proposal</a> to respond and resubmit it for review.</p>
            </div>
        @endif

        <form id="requirements" method="post" action="{{ route('activity.proposal.update', $proposal) }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <input type="hidden" name="section" value="requirements">
            <fieldset>
                <legend>Pre-activity requirements</legend>
                <x-required-note />
                @if($missing)
                    <p>Missing off-campus requirements: {{ implode(', ', $missing) }}.</p>
                @elseif($offCampus)
                    <p>All pre-activity requirements have been uploaded.</p>
                @endif
                <p class="muted">Upload or replace one or more files. Existing files are kept unless you replace them. PDF, JPG, or PNG, up to 10 MB per file.</p>
                @foreach($documents as $key => $label)
                    @php($saved = $proposal->files[$key] ?? null)
                    @php($path = is_array($saved) ? ($saved['path'] ?? null) : $saved)
                    <div class="upload-row">
                        <label for="proposal-file-{{ $key }}">{{ $label }} @if($offCampus && !$path && isset($missing[$key]))<x-required-mark />@endif</label>
                        @if($path)
                            <a href="{{ url('/requests/'.$proposal->id.'/files/'.$key) }}">{{ is_array($saved) ? ($saved['name'] ?? basename($path)) : basename($path) }}</a>
                        @elseif(isset($missing[$key]))
                            <span>Missing</span>
                        @endif
                        <input id="proposal-file-{{ $key }}" type="file" name="documents[{{ $key }}]" accept=".pdf,.jpg,.jpeg,.png" data-max-mb="10">
                    </div>
                @endforeach
            </fieldset>
            <button type="submit" class="btn orange full">Save Requirements</button>
        </form>

        <form id="details" method="post" action="{{ route('activity.proposal.update', $proposal) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="section" value="details">
            <fieldset>
                <legend>Proposal details</legend>
                <x-required-note />
                <div class="form-grid">
                    <label><span>Title <x-required-mark /></span><input name="details[title]" value="{{ old('details.title', $details['title'] ?? '') }}" maxlength="200" required></label>
                    <label><span>Venue <x-required-mark /></span><input name="details[venue]" value="{{ old('details.venue', $details['venue'] ?? '') }}" maxlength="200" required></label>
                    <label class="span-2"><span>Description <x-required-mark /></span><textarea name="details[description]" rows="4" minlength="10" maxlength="5000" required>{{ old('details.description', $details['description'] ?? '') }}</textarea></label>
                    <label><span>Start date and time <x-required-mark /></span><input type="datetime-local" name="details[starts_at]" value="{{ old('details.starts_at', $details['starts_at'] ?? '') }}" required></label>
                    <label><span>End date and time <x-required-mark /></span><input type="datetime-local" name="details[ends_at]" value="{{ old('details.ends_at', $details['ends_at'] ?? '') }}" required></label>
                    <label><span>Capacity <x-required-mark /></span><input type="number" name="details[capacity]" value="{{ old('details.capacity', $details['capacity'] ?? '') }}" min="1" max="{{ config('portal.activity_capacity_max') }}" required></label>
                    <label><span>Points <x-required-mark /></span><input type="number" name="details[points]" value="{{ old('details.points', $details['points'] ?? '') }}" min="1" max="1000" required></label>
                </div>
                <input type="hidden" name="details[off_campus]" value="0">
                <label class="check"><input type="checkbox" name="details[off_campus]" value="1" @checked(old('details.off_campus', $offCampus))> Off-campus activity</label>
            </fieldset>
            <button type="submit" class="btn orange full">Save Proposal Details</button>
        </form>

        <a class="back-link" href="/portal/leadership/propose#my-proposals">Back to My Proposals</a>
    </section>
</div>
@endsection
