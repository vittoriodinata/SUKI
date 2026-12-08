<footer class="site-footer">
    <div class="container py-5">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
            <div class="d-flex align-items-center gap-2">
                <span class="brand-mark brand-mark-sm"><i class="bi bi-stars"></i></span>
                <span class="brand-text brand-text-sm">SUKI</span>
            </div>

            <ul class="list-unstyled d-flex flex-wrap column-gap-4 row-gap-2 mb-0 footer-links">
                <li><a href="#">Privacy</a></li>
                <li><a href="#">Terms</a></li>
                <li><a href="{{ route('faqs') }}">Help center</a></li>
                <li>@include('partials.support-link', ['class' => 'btn-profile'])</li>
            </ul>

            <p class="mb-0 footer-copy">© {{ date('Y') }} SUKI. Built for bright minds.</p>
        </div>
    </div>
</footer>
