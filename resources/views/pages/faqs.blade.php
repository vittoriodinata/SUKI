@extends('layouts.app')

@section('title', 'FAQs | SUKI')

@section('content')
@include('pages.hero', [
    'eyebrow' => 'Help center',
    'title' => 'Questions, clearly answered.',
    'description' => 'Everything you need to know about joining challenges, building teams, submitting work, and winning on SUKI.',
])

<section class="page-content section-pad-sm">
    <div class="faq-wrap">
        <div class="faq-list">
            @foreach ($faqs as $faq)
                <details class="faq-item" @if($loop->first) open @endif>
                    <summary>{{ $faq[0] }}<span aria-hidden="true"><i class="bi bi-plus"></i></span></summary>
                    <p>{{ $faq[1] }}</p>
                </details>
            @endforeach
        </div>
        <div class="faq-contact">
            <h2>Still have a question?</h2>
            <p>Our support team usually replies within one working day.</p>
            @include('partials.support-link', ['class' => 'btn-suki d-inline-flex'])
        </div>
    </div>
</section>
@endsection
