<!doctype html>
<html lang="en"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $values['title'] ?? 'CVU Unit Report' }}</title>
    <link rel="stylesheet" href="{{ asset('staff.css') }}">
    <script src="{{ asset('staff.js') }}" defer></script>
</head><body>
<main class="print-page">
    <div class="brand"><img src="/staff-assets/afaaeb1608414bb233036355bd45d485ad6921e0.png" alt=""> iServe · Character and Values Unit</div>
    <h1>{{ $values['title'] ?? 'Overall Unit Report' }}</h1>
    <p>
        @if(isset($values['date_from'], $values['date_to']))
            {{ $values['date_from'] }} to {{ $values['date_to'] }}@if(!empty($values['semester'])) · @endif
        @endif
        {{ $values['semester'] ?? '' }}
    </p>
    @if($activity) @include('workspace.cvu-report-activity') @endif
    @if(filled($values['summary'] ?? null))<h2>Unit Head summary</h2><p class="text-body">{{ $values['summary'] }}</p>@endif
    @if(filled($values['unit_note'] ?? null))<h2>Issues &amp; follow-up</h2><p class="text-body">{{ $values['unit_note'] }}</p>@endif
    <button type="button" class="no-print" data-print>Print / Save PDF</button>
</main>
</body></html>
