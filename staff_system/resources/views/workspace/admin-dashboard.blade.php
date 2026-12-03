<div class="admin-overview">
    <section class="admin-metrics" aria-label="Report summary">
        @foreach($design['cards'] ?? [] as $card)
            <div class="admin-metric">
                <span class="admin-metric-icon"><img src="/staff-assets/{{ $card['icon'] }}" alt=""></span>
                <div>
                    <strong>{{ number_format($card['value']) }}</strong>
                    <span>{{ ['Returned Assistant' => 'Returned to Assistant', 'Acknowledge' => 'Acknowledged'][$card['label']] ?? $card['label'] }}</span>
                </div>
            </div>
        @endforeach
    </section>

    @include('workspace.admin-report-inbox')

    <div class="admin-overview-columns">
        <section class="admin-panel" id="unit-review" aria-labelledby="admin-unit-review-title">
            <h2 id="admin-unit-review-title"><img src="/staff-assets/26-1709.svg" alt="">Unit Review</h2>
            <div class="table-wrap">
                <table class="admin-unit-table">
                    <thead><tr>
                        <th scope="col">Unit</th>
                        <th scope="col">Awaiting Review</th>
                        <th scope="col">Under Admin Review</th>
                        <th scope="col">Returned to Assistant</th>
                        <th scope="col">Acknowledged</th>
                        <th scope="col">Total</th>
                    </tr></thead>
                    <tbody>
                        @foreach($adminOverview['unitReview'] as $unit => $totals)
                            <tr>
                                <th scope="row">{{ $unit }}</th>
                                @foreach($totals as $total)
                                    <td>{{ number_format($total) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-panel" aria-labelledby="admin-activity-title">
            <h2 id="admin-activity-title"><img src="/staff-assets/26-1742.svg" alt="">Recent Transactions</h2>
            <div class="table-wrap">
                <table class="admin-activity-table">
                    <thead><tr><th scope="col">Activity</th><th scope="col">Unit / ID</th><th scope="col">Date &amp; Time</th></tr></thead>
                    <tbody>
                        @forelse($adminOverview['recent'] as $entry)
                            @php
                                $report = str_starts_with($entry->subject, 'report:')
                                    ? $adminOverview['recentReports']->get((int) Str::after($entry->subject, ':'))
                                    : null;
                                $unit = $report ? strtoupper(Str::before($report->user->role, '_head')) : null;
                                $date = \Carbon\Carbon::parse($entry->created_at);
                                $activity = match($entry->action) {
                                    'report.approved' => 'Report acknowledged',
                                    'report.assistant_revision' => 'Report returned to Assistant',
                                    'report.awaiting_admin' => 'Report forwarded to Admin',
                                    'report.review_started' => 'Report review started',
                                    'report.pending' => 'Report submitted',
                                    default => str_replace(['.', '_'], ' ', ucfirst($entry->action)),
                                };
                                $icon = match($entry->action) {
                                    'report.approved', 'request.approved' => '26-1748.svg',
                                    'report.assistant_revision', 'report.needs_revision', 'request.needs_revision' => '26-1747.svg',
                                    default => '26-1663.svg',
                                };
                            @endphp
                            <tr>
                                <td><span class="admin-activity-label"><img src="/staff-assets/{{ $icon }}" alt="">{{ $activity }}</span></td>
                                <td>
                                    @if($report)
                                        <a href="{{ request()->fullUrlWithQuery(['report' => $report->id, 'review' => null]) }}">{{ $unit }} · RPT-{{ $unit }}-{{ str_pad($report->id, 4, '0', STR_PAD_LEFT) }}</a>
                                    @else
                                        {{ $entry->subject }}
                                    @endif
                                </td>
                                <td><time datetime="{{ $date->toIso8601String() }}">{{ $date->format('M j, Y') }}<small>{{ $date->format('g:i A') }}</small></time></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">No recent transactions.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="admin-panel admin-deadlines" aria-labelledby="admin-deadlines-title">
        <h2 id="admin-deadlines-title"><img src="/staff-assets/26-1766.svg" alt="">Upcoming Deadlines</h2>
        @if($adminOverview['deadlines']->isNotEmpty())
            <ul>
                @foreach($adminOverview['deadlines'] as $report)
                    @php($deadline = $report->created_at->copy()->addDay())
                    <li>
                        <a href="{{ request()->fullUrlWithQuery(['report' => $report->id, 'review' => null]) }}">
                            <img src="/staff-assets/26-1766.svg" alt="">
                            <span>{{ $report->title }}<time datetime="{{ $deadline->toIso8601String() }}">{{ $deadline->format('M j, Y · g:i A') }}</time></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <p>No upcoming report review deadlines.</p>
        @endif
    </section>
</div>
