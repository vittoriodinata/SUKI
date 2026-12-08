@extends('layouts.app')

@section('title', 'Organizations | SUKI')

@section('content')
@include('pages.hero', [
    'eyebrow' => 'Our network',
    'title' => 'Partners powering possibility.',
    'description' => 'Universities, foundations, and industry leaders come to SUKI to discover talent and accelerate fresh ideas.',
])

<section class="page-content section-pad-sm">
    <div class="container">
        @if($organizations->isEmpty())
            <div class="empty-panel"><h3>Our partner network is growing</h3><p>Organizations will appear here after they join SUKI.</p></div>
        @else
        <div class="row g-4">
            @foreach ($organizations as $organization)
                <div class="col-md-6 col-lg-4">
                    <article class="organization-card h-100">
                        <div class="d-flex align-items-start justify-content-between">
                        <span class="org-mark tone-{{ $organization['tone'] }}">{{ $organization['mark'] }}</span>
                            <span class="org-type">{{ $organization['type'] }}</span>
                        </div>
                        <h2>{{ $organization['name'] }}</h2>
                        <p>Creating opportunities for students to solve meaningful, real-world problems.</p>
                        <div class="organization-meta">
                            <span>{{ $organization['count'] }} competitions hosted</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        @endif
        @if ($showOrganizerCta)
        <div class="partner-cta mt-5">
            <div><p class="eyebrow">For organizations</p><h2>Bring your next challenge to SUKI.</h2></div>
            <a href="{{ route('organizer-applications.create') }}" class="btn-cta">Become a partner</a>
        </div>
        @endif
    </div>
</section>
@endsection
