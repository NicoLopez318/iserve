@if(!empty($submissionReminders))
    <section class="panel submission-reminders" aria-labelledby="submission-reminders-title">
        <div class="section-heading">
            <div>
                <h2 id="submission-reminders-title">Action required on your submissions</h2>
                <p class="muted">Please complete the missing requirements so the unit can continue reviewing your application.</p>
            </div>
            <a class="btn secondary" href="/submissions">View all submissions</a>
        </div>
        @foreach($submissionReminders as $reminder)
            <article class="record-row">
                <div>
                    <strong>{{ $reminder['ticket'] }} · {{ $reminder['title'] }}</strong>
                    <p>{{ $reminder['message'] }}</p>
                </div>
                <a class="btn secondary" href="{{ $reminder['url'] }}">{{ $reminder['action'] }}</a>
            </article>
        @endforeach
    </section>
@endif
