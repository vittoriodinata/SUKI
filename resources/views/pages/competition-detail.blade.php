@extends('layouts.app')

@section('title', $competition->title.' | SUKI')

@section('content')
<section class="competition-detail-hero">
    <div class="container">
        @if ($errors->has('registration'))
            <div class="notice-error" role="alert">{{ $errors->first('registration') }}</div>
        @endif

        @if (session('status'))
            <div class="notice-success" role="status">
                {{ session('status') }}
                @if ($competition->official_form_url)
                    <a href="{{ $competition->official_form_url }}" target="_blank" rel="noopener">Open official form</a>
                @endif
            </div>
        @endif

        <a class="back-link" href="{{ route('competitions') }}">← All competitions</a>
        <div class="detail-grid">
            <div>
                @if ($competition->banner_path)
                    <img class="competition-banner" src="{{ Storage::disk('public')->url($competition->banner_path) }}" alt="{{ $competition->title }} banner">
                @endif
                <span class="detail-category">{{ $competition->category ?: 'Competition' }}</span>
                <span class="status-pill">{{ ucfirst($competition->competition_status) }}</span>
                <p class="detail-organizer">
                    <a href="{{ route('organizations.show', $competition->organization) }}">{{ $competition->organization?->name ?: 'SUKI' }}</a>
                    @if ($competition->organization?->verified_at)
                        <span aria-label="Verified organization">✓ Verified</span>
                    @endif
                </p>
                <h1>{{ $competition->title }}</h1>
                <div class="competition-meta">
                    <span>{{ ucfirst($competition->mode ?: 'Mode not set') }}</span>
                    @if ($competition->mode !== 'online' && $competition->location)
                        <span>{{ $competition->location }}</span>
                    @endif
                    <span>{{ (float) ($competition->fee ?? 0) > 0 ? 'Rp '.number_format($competition->fee, 0) : 'Free' }}</span>
                </div>
            </div>

            <aside class="detail-registration">
                <span class="eyebrow">Registration</span>
                <strong>{{ $competition->prize_description ?: 'Prize details coming soon' }}</strong>
                <dl>
                    <div>
                        <dt>Deadline</dt>
                        <dd>{{ ($competition->registration_deadline ?? $competition->registration_closes_at)?->format('M d, Y H:i') ?? 'See details' }}</dd>
                    </div>
                    <div>
                        <dt>Participants</dt>
                        <dd>{{ number_format($competition->registrations_count) }}</dd>
                    </div>
                </dl>

                @if (($competition->registration_deadline ?? $competition->registration_closes_at) && $competition->competition_status === 'open')
                    <p id="deadline-countdown" data-deadline="{{ ($competition->registration_deadline ?? $competition->registration_closes_at)->toIso8601String() }}" aria-live="polite"></p>
                @endif

                @if ($isRegistered)
                    <span class="status-pill">Registered</span>
                @elseif ($canRegister)
                    <a class="btn-suki d-block text-center" href="{{ route('competitions.register.create', $competition->slug) }}">Join</a>
                @elseif ($needsLogin)
                    <a class="btn-suki d-block text-center" href="{{ $loginUrl }}">Log in to join</a>
                @else
                    <p class="notice-error" role="status">{{ $blockedReason }}</p>
                @endif

                @if ($competition->official_form_url)
                    <a class="small-button d-block text-center mt-2" href="{{ $competition->official_form_url }}" target="_blank" rel="noopener">Official registration form</a>
                @endif
            </aside>
        </div>
    </div>
</section>

<section class="section-pad-sm">
    <div class="container detail-content">
        <article>
            <h2>Overview</h2>
            <div class="prose-copy">{!! nl2br(e($competition->description)) !!}</div>

            <h2>Eligibility</h2>
            <ul>
                @forelse ($eligibilityItems as $item)
                    <li>{{ $item }}</li>
                @empty
                    <li>See competition overview for eligibility details.</li>
                @endforelse
            </ul>

            <h2>Requirements</h2>
            <ul>
                @forelse ($requirementItems as $item)
                    <li>{{ $item }}</li>
                @empty
                    <li>See competition overview for requirements.</li>
                @endforelse
            </ul>

            <h2>Key dates</h2>
            <dl class="competition-timeline">
                <div>
                    <dt>Registration opens</dt>
                    <dd>{{ $competition->registration_opens_at?->format('M d, Y H:i') ?? 'Open now' }}</dd>
                </div>
                <div>
                    <dt>Registration deadline</dt>
                    <dd>{{ ($competition->registration_deadline ?? $competition->registration_closes_at)?->format('M d, Y H:i') ?? 'Not specified' }}</dd>
                </div>
                <div>
                    <dt>Competition starts</dt>
                    <dd>{{ $competition->starts_at?->format('M d, Y H:i') ?? 'To be announced' }}</dd>
                </div>
                <div>
                    <dt>Competition ends</dt>
                    <dd>{{ $competition->ends_at?->format('M d, Y H:i') ?? 'To be announced' }}</dd>
                </div>
                <div>
                    <dt>Winner announcement</dt>
                    <dd>{{ $competition->announcement_at?->format('M d, Y H:i') ?? 'To be announced' }}</dd>
                </div>
            </dl>

            <h2>Prize</h2>
            <p>{{ $competition->prize_description ?: 'Prize details will be announced.' }}</p>

            <h2>Participation</h2>
            <p>{{ ucfirst($competition->participation_type) }}
                @if (in_array($competition->participation_type, ['team', 'both']))
                    · {{ $competition->min_team_size ?? $competition->team_size_min }}–{{ $competition->max_team_size ?? $competition->team_size_max }} members
                @endif
            </p>

            <h2>Contact</h2>
            <p>{{ $competition->contact_email ?: $competition->organization?->contact_email ?: 'Contact the hosting organization.' }}</p>

            @if ($competition->external_url)
                <a href="{{ $competition->external_url }}" target="_blank" rel="noopener">Official website</a>
            @endif

            @if ($competition->guidebook_url)
                <a class="ms-3" href="{{ $competition->guidebook_url }}" target="_blank" rel="noopener">Guidebook</a>
            @endif
        </article>
    </div>
</section>

@if ($relatedCompetitions->isNotEmpty())
    <section class="section-pad-sm">
        <div class="container">
            <h2>Related competitions</h2>
            <div class="row g-4">
                @foreach ($relatedCompetitions as $related)
                    <div class="col-md-6 col-lg-4">
                        @include('competition', ['item' => [
                            'category' => $related->category,
                            'title' => $related->title,
                            'description' => \Illuminate\Support\Str::limit(trim(strip_tags($related->description)), 140),
                            'deadline' => ($related->registration_deadline ?? $related->registration_closes_at)?->format('M d, Y') ?? 'See details',
                            'participants' => number_format($related->registrations_count),
                            'prize' => $related->prize_description ?: 'See details',
                            'accent' => 'tech',
                            'icon' => 'code-slash',
                            'url' => route('competitions.show', $related->slug),
                            'status' => $related->competition_status,
                        ]])
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif

<script>
document.addEventListener('DOMContentLoaded', () => {
    const element = document.getElementById('deadline-countdown');
    if (!element) return;
    const deadline = new Date(element.dataset.deadline);
    const updateCountdown = () => {
        const remaining = deadline - Date.now();
        if (remaining <= 0) {
            element.textContent = 'Registration closed';
            return;
        }
        const days = Math.floor(remaining / 86400000);
        const hours = Math.floor(remaining % 86400000 / 3600000);
        const minutes = Math.floor(remaining % 3600000 / 60000);
        element.textContent = `${days}d ${hours}h ${minutes}m remaining`;
    };
    updateCountdown();
    setInterval(updateCountdown, 60000);
});
</script>
@endsection
