@extends('layouts.website')
@section('title', 'Frequently Asked Questions')
@section('meta_description', 'Answers to common questions about jobs, accounts, subscriptions, resumes and messaging on ' . config('app.name') . '.')

@section('meta')
@php
    $ldItems = [];
    foreach ($faqs as $items) {
        foreach ($items as $faq) {
            $ldItems[] = ['@type' => 'Question', 'name' => $faq->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags((string) $faq->answer)]];
        }
    }
    if ($ldItems) {
        echo '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $ldItems], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
    }
@endphp
@endsection

@section('content')
<section class="page-hero">
    <div class="container text-center">
        <span class="hero-eyebrow">Help &amp; Support</span>
        <h1 class="page-hero-title">Frequently Asked Questions</h1>
        <p class="page-hero-subtitle mx-auto">Everything you need to know about using {{ config('app.name') }}</p>
        <form class="mt-4" role="search" onsubmit="return false">
            <div class="input-group mx-auto" style="max-width:480px">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="search" id="faqSearch" class="form-control" placeholder="Search questions…" aria-label="Search FAQ questions">
            </div>
        </form>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:860px">
        @forelse($faqs as $category => $items)
        @php $catSlug = \Illuminate\Support\Str::slug($category ?: 'general'); @endphp
        <div class="faq-group mb-5" data-faq-group>
            <div class="d-flex align-items-center gap-3 mb-3">
                @php $art = \App\Support\CardArt::for($category ?: 'general questions'); @endphp
                <span class="category-art" style="background: {{ $art['gradient'] }};width:44px;height:44px;font-size:1.1rem"><i class="bi {{ $art['icon'] }}"></i></span>
                <div>
                    <h2 class="h4 mb-0 fw-bold" id="cat-{{ $catSlug }}">{{ Str::headline($category ?: 'General') }}</h2>
                    <div class="text-muted small">{{ $items->count() }} {{ Str::plural('question', $items->count()) }}</div>
                </div>
            </div>
            <div class="accordion" id="faq-{{ $catSlug }}">
                @foreach($items as $i => $faq)
                <div class="accordion-item" data-faq-item>
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f-{{ $catSlug }}-{{ $i }}" aria-expanded="false">
                            {{ $faq->question }}
                        </button>
                    </h3>
                    <div id="f-{{ $catSlug }}-{{ $i }}" class="accordion-collapse collapse" data-bs-parent="#faq-{{ $catSlug }}">
                        <div class="accordion-body">{{ $faq->answer }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @empty
        <div class="empty-state">
            <i class="bi bi-question-circle display-4 text-muted"></i>
            <h5 class="mt-3">No FAQs published yet</h5>
            <p class="text-muted">We're still preparing answers — try the help center or contact us directly.</p>
            <div class="d-flex gap-2 justify-content-center">
                <a href="{{ route('help') }}" class="btn btn-outline-primary">Help center</a>
                <a href="{{ route('contact') }}" class="btn btn-primary">Contact us</a>
            </div>
        </div>
        @endforelse

        <div class="empty-state d-none" id="faqNoResults">
            <i class="bi bi-search display-4 text-muted"></i>
            <h5 class="mt-3">No matching questions</h5>
            <p class="text-muted">Try a different keyword, or contact us and we'll help directly.</p>
            <a href="{{ route('contact') }}" class="btn btn-primary">Contact support</a>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container text-center" style="max-width:640px">
        <h2 class="section-title">Still stuck?</h2>
        <p class="section-subtitle">Our team is happy to help — reach out any time.</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            <a href="{{ route('contact') }}" class="btn btn-primary"><i class="bi bi-chat-dots me-1"></i>Contact us</a>
            <a href="{{ route('help') }}" class="btn btn-outline-primary">Help center</a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    const input = document.getElementById('faqSearch');
    if (!input) return;
    input.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        let anyVisible = false;
        document.querySelectorAll('[data-faq-item]').forEach(function (item) {
            const text = item.textContent.toLowerCase();
            const show = !q || text.includes(q);
            item.style.display = show ? '' : 'none';
            if (show) anyVisible = true;
        });
        document.querySelectorAll('[data-faq-group]').forEach(function (g) {
            const hasVisible = g.querySelector('[data-faq-item]:not([style*="none"])');
            g.style.display = hasVisible ? '' : 'none';
        });
        document.getElementById('faqNoResults').classList.toggle('d-none', anyVisible);
    });
})();
</script>
@endpush
