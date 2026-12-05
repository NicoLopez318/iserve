@extends('workspace.layout')

@section('content')
    @php($fileUrl = route('staff.organization-document.file', ['serviceRequest' => $serviceRequest, 'key' => $key]))
    <section class="panel organization-document-preview" aria-label="Organization document preview">
        <div class="toolbar">
            <a class="button quiet" href="{{ route('staff.organization-documents', array_filter($filters)) }}">Back to Organization Documents</a>
            <div class="organization-document-actions">
                @if($preview && $preview !== 'text/plain')
                    <a class="button quiet" href="{{ $fileUrl }}" target="_blank" rel="noopener">Open in new tab</a>
                @endif
                <a class="button" href="{{ $fileUrl }}?download=1">Download original</a>
            </div>
        </div>
        <h2>{{ $file['name'] }}</h2>
        <p>{{ $serviceRequest->details['title'] ?? $serviceRequest->ticket }} · {{ $serviceRequest->ticket }}</p>

        @if($preview === 'application/pdf')
            <iframe class="organization-document-frame" src="{{ $fileUrl }}" title="Preview {{ $file['name'] }}"></iframe>
        @elseif(in_array($preview, ['image/jpeg', 'image/png'], true))
            <img class="organization-document-image" src="{{ $fileUrl }}" alt="Preview of {{ $file['name'] }}">
        @elseif($preview === 'text/plain')
            <p>Text preview. Download the original for formatting and images.</p>
            <pre class="organization-document-text">{{ $text }}</pre>
        @else
            <p>A preview is unavailable for this file. Use Download original to open it on your device.</p>
        @endif
    </section>
@endsection
