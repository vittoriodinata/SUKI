@extends('layouts.app')

@section('title', ($settings['about_eyebrow'] ?? 'About SUKI').' | SUKI')

@section('content')
@include('pages.hero', [
    'eyebrow' => $settings['about_eyebrow'] ?? '',
    'title' => $settings['about_title'] ?? '',
    'description' => $settings['about_description'] ?? '',
])

<section class="page-content section-pad-sm">
    <div class="container how-it-works">
        <div>
            <p class="eyebrow">{{ $settings['about_eyebrow'] ?? '' }}</p>
            <h2 class="section-title">{{ $settings['about_process_title'] ?? '' }}</h2>
            <p class="section-lead">{{ $settings['about_process_description'] ?? '' }}</p>
        </div>
        <div class="steps-list">
            @foreach ([1, 2, 3] as $step)
                <article>
                    <span>{{ str_pad((string) $step, 2, '0', STR_PAD_LEFT) }}</span>
                    <div>
                        <h3>{{ $settings['about_step'.$step.'_title'] ?? '' }}</h3>
                        <p>{{ $settings['about_step'.$step.'_description'] ?? '' }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </div>

    <div class="container">
        <div class="about-stats">
            <div>
                <strong>{{ number_format($stats['competitions']) }}</strong>
                <span>published competitions</span>
            </div>
            <div>
                <strong>{{ number_format($stats['organizations']) }}</strong>
                <span>verified organizations</span>
            </div>
            <div>
                <strong>{{ number_format($stats['participants']) }}</strong>
                <span>participants</span>
            </div>
            <div>
                <strong>{{ number_format($stats['winners']) }}</strong>
                <span>announced winners</span>
            </div>
        </div>

        <section class="mt-5">
            <p class="eyebrow">{{ $settings['about_team_eyebrow'] ?? '' }}</p>
            <h2 class="section-title">{{ $settings['about_team_title'] ?? '' }}</h2>
            <div class="about-team-grid">
                @forelse ($teamMembers as $member)
                    <article class="about-team-card">
                        @if ($member->avatar_path)
                            <img class="profile-avatar-large" src="{{ Storage::disk('public')->url($member->avatar_path) }}" alt="{{ $member->name }}">
                        @endif
                        <h3>{{ $member->name }}</h3>
                        @if ($member->title)
                            <p><strong>{{ $member->title }}</strong></p>
                        @endif
                        @if ($member->bio)
                            <p>{{ $member->bio }}</p>
                        @endif
                    </article>
                @empty
                    <p>No team members have been added.</p>
                @endforelse
            </div>
        </section>

        <section class="mt-5">
            <p class="eyebrow">{{ $settings['about_partners_eyebrow'] ?? '' }}</p>
            <h2 class="section-title">{{ $settings['about_partners_title'] ?? '' }}</h2>
            <div class="about-partner-list">
                @forelse ($partners as $partner)
                    <article class="about-partner-card">
                        <strong>{{ $partner->name }}</strong>
                        <p>{{ $partner->description ?: ucfirst($partner->type) }}</p>
                    </article>
                @empty
                    <p>No verified organizations yet.</p>
                @endforelse
            </div>
        </section>

        <div class="about-bottom-cta">
            <h2>{{ $settings['about_cta_title'] ?? '' }}</h2>
            <a href="{{ route('competitions') }}" class="btn-suki d-inline-flex align-items-center gap-2">Explore competitions <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            @include('partials.support-link', ['class' => 'btn-suki-outline'])
        </div>
    </div>
</section>
@endsection
