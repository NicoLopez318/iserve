@if(auth()->user()->role === 'admin' && $q->status === 'awaiting_admin' && !isset($q->snapshot['admin_review_started_at']))
    @php
        $startPath = '/workspace/report/'.$q->id.'/start';
    @endphp
    <form method="post" action="{{ ($adminInbox ?? false) ? url()->query($startPath, request()->only(['unit', 'search', 'status', 'reports'])) : $startPath }}">
        @csrf
        <input type="hidden" name="page" value="{{ $page }}">
        <button class="table-action">Start Review</button>
    </form>
@else
    @php
        $continueReview = auth()->user()->role === 'admin' && $q->status === 'awaiting_admin';
        $action = match(true) {
            in_array($q->status, ['draft', 'needs_revision']) && $q->user_id === auth()->id() => 'Edit',
            $q->status === 'approved' => 'View',
            $continueReview => 'Continue Review',
            default => 'Review',
        };
    @endphp
    <a @class(['button table-action', 'outline' => $q->status === 'approved' || (($adminInbox ?? false) && $continueReview)])
        href="{{ request()->fullUrlWithQuery(['report' => $q->id, 'review' => null]) }}">{{ $action }}</a>
@endif
