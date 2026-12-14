@php
    $siteName = \App\Models\Setting::get('site_name', 'JobPortal');
    $siteLogo = \App\Models\Setting::get('site_logo');
    $logoUrl = $siteLogo ? asset('storage/' . $siteLogo) : null;
    $siteTagline = \App\Models\Setting::get('site_tagline', 'Find your dream job');

    $footerPages = \Illuminate\Support\Facades\Cache::remember('footer.pages', 300, function () {
        return \App\Models\Page::where('is_active', true)->where('show_in_footer', true)->orderBy('title')->get(['title', 'slug']);
    });

    $contactEmail = \App\Models\Setting::get('contact_email') ?: \App\Models\Setting::get('site_email');
    $contactPhone = \App\Models\Setting::get('contact_phone') ?: \App\Models\Setting::get('site_phone');
    $contactAddress = \App\Models\Setting::get('contact_address');
@endphp

<footer class="site-footer">
    <div class="container">
        <div class="row g-4 g-lg-5">
            {{-- Brand + newsletter --}}
            <div class="col-lg-4 col-md-6">
                <a class="d-flex align-items-center gap-2 mb-3 text-decoration-none" href="{{ route('home') }}">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $siteName }}" style="height:34px;width:auto">
                    @else
                        <span class="logo-badge">{{ strtoupper(substr($siteName, 0, 1)) }}</span>
                    @endif
                    <span class="fw-800 fs-5 text-white">{{ $siteName }}</span>
                </a>
                <p class="fs-13 pe-lg-4 mb-3">{{ $siteTagline }}. Browse verified jobs, build your resume, and connect with employers — all in one place.</p>

                @if($contactEmail || $contactPhone || $contactAddress)
                    <div class="mb-3">
                        @if($contactEmail)
                            <div class="footer-contact-item"><i class="bi bi-envelope"></i><a href="mailto:{{ $contactEmail }}" class="text-reset text-decoration-none">{{ $contactEmail }}</a></div>
                        @endif
                        @if($contactPhone)
                            <div class="footer-contact-item"><i class="bi bi-telephone"></i><a href="tel:{{ preg_replace('/[^+0-9]/', '', $contactPhone) }}" class="text-reset text-decoration-none">{{ $contactPhone }}</a></div>
                        @endif
                        @if($contactAddress)
                            <div class="footer-contact-item"><i class="bi bi-geo-alt"></i><span>{{ $contactAddress }}</span></div>
                        @endif
                    </div>
                @endif

                <div class="d-flex mt-2">
                    @if($fb = \App\Models\Setting::get('facebook_url'))<a class="social-btn" href="{{ $fb }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>@endif
                    @if($tw = \App\Models\Setting::get('twitter_url'))<a class="social-btn" href="{{ $tw }}" target="_blank" rel="noopener" aria-label="X (Twitter)"><i class="bi bi-twitter-x"></i></a>@endif
                    @if($li = \App\Models\Setting::get('linkedin_url'))<a class="social-btn" href="{{ $li }}" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>@endif
                    @if($ig = \App\Models\Setting::get('instagram_url'))<a class="social-btn" href="{{ $ig }}" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>@endif
                    @if($yt = \App\Models\Setting::get('youtube_url'))<a class="social-btn" href="{{ $yt }}" target="_blank" rel="noopener" aria-label="YouTube"><i class="bi bi-youtube"></i></a>@endif
                </div>
            </div>

            {{-- Job Seekers --}}
            <div class="col-lg-2 col-md-3 col-6">
                <h6>Job Seekers</h6>
                <a href="{{ route('jobs.index') }}">Find Jobs</a>
                <a href="{{ route('companies.index') }}">Companies</a>
                <a href="{{ route('resume-builder') }}">Resume Builder</a>
                <a href="{{ route('pricing') }}">Pricing</a>
                <a href="{{ route('career-resources') }}">Career Resources</a>
                @auth
                    @if(auth()->user()->isCandidate())
                        <a href="{{ route('candidate.saved-jobs.index') }}">Saved Jobs</a>
                    @endif
                @endauth
            </div>

            {{-- Employers --}}
            <div class="col-lg-2 col-md-3 col-6">
                <h6>Employers</h6>
                <a href="{{ route('register', ['role' => 'employer']) }}">Post a Job</a>
                <a href="{{ route('register', ['role' => 'employer']) }}">Register Employer</a>
                <a href="{{ route('pricing') }}">Pricing</a>
                <a href="{{ route('candidates.index') }}">Search Candidates</a>
                <a href="{{ route('help') }}">Help Center</a>
            </div>

            {{-- Resources --}}
            <div class="col-lg-2 col-md-3 col-6">
                <h6>Resources</h6>
                <a href="{{ route('blogs.index') }}">Blog</a>
                <a href="{{ route('faqs') }}">FAQs</a>
                <a href="{{ route('help') }}">Help Center</a>
                <a href="{{ route('contact') }}">Contact Us</a>
                <a href="{{ route('salary-guide') }}">Salary Guide</a>
            </div>

            {{-- Legal / CMS pages --}}
            <div class="col-lg-2 col-md-3 col-6">
                <h6>Company</h6>
                @forelse($footerPages as $p)
                    <a href="{{ route('page.show', $p->slug) }}">{{ $p->title }}</a>
                @empty
                    <a href="{{ route('contact') }}">Contact</a>
                @endforelse
            </div>
        </div>

        {{-- Newsletter --}}
        <div class="row mt-4 pt-4 border-top border-white border-opacity-10">
            <div class="col-lg-8">
                <h6 class="text-white mb-1">Get job alerts &amp; career tips</h6>
                <p class="fs-13 mb-0" style="color:rgba(255,255,255,.55)">Subscribe for weekly updates on new jobs and hiring trends.</p>
            </div>
            <div class="col-lg-4 mt-3 mt-lg-0">
                <form action="{{ route('newsletter.subscribe') }}" method="POST" class="footer-newsletter">
                    @csrf
                    <input type="email" name="email" class="form-control" placeholder="Your email address" required aria-label="Email address">
                    <button type="submit" class="btn btn-gradient btn-sm text-nowrap">Subscribe</button>
                </form>
            </div>
        </div>

        <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2">
            <span>&copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.</span>
            @if($contactEmail || $contactPhone)
                <span>{{ $contactEmail }}@if($contactEmail && $contactPhone) &middot; @endif{{ $contactPhone }}</span>
            @endif
        </div>
    </div>
</footer>
