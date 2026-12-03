@php
    $units = ['' => 'All Units', 'CVU' => 'CVU', 'SFU' => 'SFU', 'SLU' => 'SLU'];
    $statuses = [
        'awaiting_review' => 'Awaiting Review',
        'under_admin_review' => 'Under Admin Review',
        'assistant_revision' => 'Returned to Assistant',
        'approved' => 'Acknowledged',
        'rejected' => 'Declined',
        'pending' => 'Under Assistant Review',
        'needs_revision' => 'Returned to Unit',
        'draft' => 'Draft',
    ];
    $activeUnit = request()->query('unit', '');
    $filters = request()->only(['search', 'status']);
@endphp

<section class="admin-panel admin-inbox" aria-labelledby="admin-inbox-title">
    <h2 id="admin-inbox-title"><img src="/staff-assets/26-1663.svg" alt="">Reports Inbox</h2>
    <div class="admin-inbox-toolbar">
        <nav class="admin-unit-tabs" aria-label="Filter reports by unit">
            @foreach($units as $unit => $label)
                <a href="{{ url()->query('/workspace/dashboard', $filters + ($unit ? ['unit' => $unit] : [])) }}" @if($activeUnit === $unit) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <form class="admin-inbox-filters" method="get" action="/workspace/dashboard">
            @if(is_string($activeUnit) && isset($units[$activeUnit]) && $activeUnit !== '')
                <input type="hidden" name="unit" value="{{ $activeUnit }}">
            @endif
            <div class="admin-search">
                <input name="search" type="search" aria-label="Search reports" placeholder="Search report or ID…" value="{{ request()->string('search') }}">
                <button type="submit" aria-label="Apply report filters"><img src="/staff-assets/21-4727.svg" alt=""></button>
            </div>
            <select name="status" aria-label="Report status" data-submit-on-change>
                <option value="">All Statuses</option>
                @foreach($statuses as $status => $label)
                    <option value="{{ $status }}" @selected(request()->query('status') === $status)>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="table-wrap admin-inbox-table" tabindex="0" role="region" aria-label="Reports inbox results">
        <table>
            <thead><tr>
                <th scope="col">Report / ID</th><th scope="col">Unit</th><th scope="col">Received by Admin</th><th scope="col">Status</th><th scope="col" class="table-action-cell">Action</th>
            </tr></thead>
            <tbody>
                @forelse($reports as $q)
                    @php
                        $unit = strtoupper(Str::before($q->user->role, '_head'));
                        $receivedAt = $adminOverview['received']->get('report:'.$q->id);
                        $received = $receivedAt ? \Carbon\Carbon::parse($receivedAt) : null;
                        $status = $q->status === 'awaiting_admin' ? (isset($q->snapshot['admin_review_started_at']) ? 'under_admin_review' : 'awaiting_review') : $q->status;
                    @endphp
                    <tr>
                        <td><strong>{{ $q->title }}</strong><small>RPT-{{ $unit }}-{{ str_pad($q->id, 4, '0', STR_PAD_LEFT) }}</small></td>
                        <td>{{ $unit }}</td>
                        <td>
                            @if($received)
                                <time datetime="{{ $received->toIso8601String() }}">{{ $received->format('M j, Y') }}<small>{{ $received->format('g:i A') }}</small></time>
                            @else
                                —
                            @endif
                        </td>
                        <td><span class="status {{ $status }}">{{ $statuses[$status] ?? str($status)->headline() }}</span></td>
                        <td class="table-action-cell">@include('workspace.report-list-action', ['adminInbox' => true])</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No reports found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="admin-inbox-footer">
        @if($reports->count())
            <span>Showing {{ $reports->firstItem() }}–{{ $reports->lastItem() }} of {{ $reports->total() }} reports</span>
        @endif
        {{ $reports->onEachSide(1)->links('workspace.sfu-pagination', ['paginationLabel' => 'Report pages', 'showSinglePage' => true]) }}
    </div>
</section>
