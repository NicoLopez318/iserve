@extends('layouts.blue')

@section('title', 'All Submissions · iServe')

@section('content')
    <div class="center-page wide-form all-submissions-page">
        <h1>All Submissions</h1>
        @include('components.flash')
        @include('portal.submission-reminders')

        <section class="blue-card inline-card" aria-labelledby="all-submissions-title">
            <div class="section-heading">
                <h2 id="all-submissions-title">My applications and requests</h2>
                <a class="btn orange" href="/transactions">New transaction +</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th scope="col">Ticket</th><th scope="col">Submission</th><th scope="col">Requirements</th><th scope="col">Status</th><th scope="col">Submitted</th><th scope="col"></th></tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $request)
                            @php($missing = $missingByRequest[$request->id] ?? [])
                            <tr>
                                <td>{{ $request->ticket }}</td>
                                <td>{{ App\Models\ServiceRequest::kinds()[$request->kind] ?? ucwords(str_replace('-', ' ', $request->kind)) }}</td>
                                <td>
                                    @if($missing)
                                        <span class="badge needs_revision">{{ count($missing) }} missing</span>
                                    @elseif($request->status === 'needs_revision')
                                        <span class="badge needs_revision">Review requested</span>
                                    @else
                                        <span class="badge approved">Complete</span>
                                    @endif
                                </td>
                                <td><span class="badge {{ $request->status }}">{{ str_replace('_', ' ', $request->status) }}</span></td>
                                <td>{{ $request->created_at->format('M j, Y') }}</td>
                                <td><a href="/requests/{{ $request->id }}">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">No submissions yet. Choose a transaction to get started.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <a class="back-link" href="/">Back to iServe</a>
    </div>
@endsection
