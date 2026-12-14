@extends('layouts.website')
@section('title', 'Help Center')
@section('meta_description', 'Get help with your account, jobs, applications, subscriptions and more — browse categories and frequently asked questions.')

@section('content')
@php
    // Count FAQs per support category (case-insensitive match on category name).
    $faqCountFor = function ($catName) use ($faqs) {
        $needle = mb_strtolower($catName);
        $count = 0;
        foreach ($faqs as $cat => $items) {
            if (mb_strtolower((string) $cat) === $needle || str_contains(mb_strtolower((string) $cat), $needle) || str_contains($needle, mb_strtolower((string) $cat))) {
                $count += $items->count();
            }
        }
        return $count;
    };
@endphp

<section class="page-hero">
    <div class="container text-center">
        <span class="hero-eyebrow">Help Center</span>
        <h1 class="page-hero-title">How can we help?</h1>
        <p class="page-hero-subtitle mx-auto">Browse topics below or search our FAQ library for instant answers.</p>
        <form class="mt-4" role="search" onsubmit="return false">
            <div class="input-group mx-auto" style="max-width:480px">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="search" id="helpSearch" class="form-control" placeholder="Search help topics…" aria-label="Search help">
            </div>
        </form>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:1000px">
        {{-- ═══ SUPPORT CATEGORIES ═══ --}}
        @if($categories->isNotEmpty())
        <div class="row g-3 mb-5">
            @foreach($categories as $cat)
            @php $art = \App\Support\CardArt::for($cat->name); $count = $faqCountFor($cat->name); @endphp
            <div class="col-md-4">
                <div class="kpi-card h-100">
                    <div class="kpi-icon kpi-purple"><i class="bi {{ $art['icon'] }}"></i></div>
                    <div>
                        <div class="fw-bold">{{ $cat->name }}</div>
                        <div class="text-muted small">
                            @if($count) {{ $count }} related {{ Str::plural('FAQ', $count) }}@else Browse FAQs &amp; contact support @endif
                        </div>
                        @if($count)<a href="{{ route('faqs') }}#cat-{{ \Illuminate\Support\Str::slug($cat->name) }}" class="text-primary small">View FAQs <i class="bi bi-arrow-right"></i></a>@endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        {{-- ═══ QUICK LINKS ═══ --}}
        <div class="row g-3 mb-5">
            <div class="col-md-4">
                <a href="{{ route('faqs') }}" class="kpi-card h-100 text-decoration-none">
                    <div class="kpi-icon kpi-blue"><i class="bi bi-question-circle"></i></div>
                    <div><div class="fw-bold text-dark">FAQs</div><div class="text-muted small">Browse all frequently asked questions</div></div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="{{ route('contact') }}" class="kpi-card h-100 text-decoration-none">
                    <div class="kpi-icon kpi-teal"><i class="bi bi-chat-dots"></i></div>
                    <div><div class="fw-bold text-dark">Contact support</div><div class="text-muted small">Send us a message — we reply within a day</div></div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="{{ route('career-resources') }}" class="kpi-card h-100 text-decoration-none">
                    <div class="kpi-icon kpi-green"><i class="bi bi-journal-bookmark"></i></div>
                    <div><div class="fw-bold text-dark">Career resources</div><div class="text-muted small">Guides for interviews, salaries &amp; growth</div></div>
                </a>
            </div>
        </div>

        {{-- ═══ FAQ LIBRARY ═══ --}}
        @foreach($faqs as $category => $items)
        <h5 class="mt-4 mb-3">{{ Str::headline($category ?: 'General') }}</h5>
        <div class="accordion mb-4" id="help-faq-{{ $loop->index }}">
            @foreach($items as $i => $faq)
            <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#h-{{ $loop->parent->index }}-{{ $i }}" aria-expanded="false">{{ $faq->question }}</button></h3>
                <div id="h-{{ $loop->parent->index }}-{{ $i }}" class="accordion-collapse collapse" data-bs-parent="#help-faq-{{ $loop->parent->index }}"><div class="accordion-body">{{ $faq->answer }}</div></div>
            </div>
            @endforeach
        </div>
        @endforeach

        <div class="card mt-4 text-center"><div class="card-body py-4">
            <h5>Still need help?</h5>
            <p class="text-muted small">Our support team is ready to assist you.</p>
            <a href="{{ route('contact') }}" class="btn btn-primary"><i class="bi bi-chat-dots me-1"></i>Contact Support</a>
            <a href="{{ route('faqs') }}" class="btn btn-outline-primary ms-2">All FAQs</a>
        </div></div>
    </div>
</section>
@endsection

@push('scripts')
<script>
// Live-filter the FAQ accordion on this page.
(function () {
    const input = document.getElementById('helpSearch');
    if (!input) return;
    const items = Array.from(document.querySelectorAll('.accordion-item'));
    input.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        let anyVisible = false;
        items.forEach(function (item) {
            const show = !q || item.textContent.toLowerCase().includes(q);
            item.style.display = show ? '' : 'none';
            if (show) anyVisible = true;
        });
        document.querySelectorAll('.accordion').forEach(function (acc) {
            acc.style.display = acc.querySelector('.accordion-item:not([style*="none"])') ? '' : 'none';
        });
    });
})();
</script>
@endpush
