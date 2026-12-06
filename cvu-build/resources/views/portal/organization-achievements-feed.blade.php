@if($organizationAchievements->isNotEmpty())
<section class="panel organization-achievement-feed" aria-labelledby="organization-achievements-title">
    <div class="section-heading">
        <h2 id="organization-achievements-title">Member Achievements</h2>
        <small>Approved achievements from your organization</small>
    </div>
    @foreach($organizationAchievements as $achievement)
        <article class="organization-achievement-card">
            <div class="organization-achievement-heading">
                <div>
                    <strong>{{ $achievement->user->name }}</strong>
                    <small>{{ $achievement->created_at->diffForHumans() }}</small>
                </div>
                <span class="badge approved">Achievement</span>
            </div>
            <h3>{{ $achievement->details['title'] ?? $achievement->ticket }}</h3>
            @if(filled($achievement->details['description'] ?? null))
                <p class="pre-wrap">{{ $achievement->details['description'] }}</p>
            @endif
        </article>
    @endforeach
</section>
@endif
