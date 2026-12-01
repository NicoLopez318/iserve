@if($location)
    <small class="cvu-record-muted cvu-log-location">{{ $label }} location {{ $location['latitude'] }}, {{ $location['longitude'] }} (±{{ $location['accuracy_m'] }} m)</small>
@elseif($time)
    <small class="cvu-record-muted cvu-log-location">{{ $label }} location unavailable</small>
@endif
