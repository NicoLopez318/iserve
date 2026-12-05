@php($extension = strtolower(pathinfo($path ?: '', PATHINFO_EXTENSION)))
@if(in_array($extension, ['jpg', 'jpeg', 'png'], true))
    @include('workspace.membership-image-preview')
@elseif($extension === 'pdf')
    @php($previewUrl = route('staff.requests.attachment-view', ['serviceRequest' => $item, 'key' => $key]))
    <details class="membership-pdf-preview">
        <summary>Preview {{ $filename }}</summary>
        <iframe src="{{ $previewUrl }}" title="Preview {{ $filename }}" loading="lazy"></iframe>
        <a href="{{ $previewUrl }}" target="_blank" rel="noopener">Open PDF in new tab</a>
    </details>
@endif
