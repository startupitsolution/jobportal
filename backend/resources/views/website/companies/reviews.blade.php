@extends('layouts.website')
@section('title', 'Reviews — ' . $company->name)
@section('meta_description', 'Read employee reviews and ratings for ' . $company->name . ' on ' . config('app.name') . '.')

@section('content')
{{-- ═══ HERO — company identity + rating snapshot ═══ --}}
<section class="page-hero rv-hero">
    <div class="container">
        <div class="rv-hero-wrap">
            <a href="{{ route('companies.show', $company) }}" class="rv-company-card">
                @if($company->logo)
                    <img src="{{ asset('storage/'.$company->logo) }}" alt="{{ $company->name }} logo" class="rv-company-logo">
                @else
                    <span class="rv-company-logo rv-company-initial">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                @endif
                <span class="rv-company-info">
                    <span class="rv-company-name">{{ $company->name }}</span>
                    <span class="rv-company-meta">
                        @if($company->industry)<i class="bi bi-briefcase"></i> {{ $company->industry->name }}@endif
                        @if($company->headquarters)<i class="bi bi-geo-alt"></i> {{ $company->headquarters }}@endif
                        @if($company->verification_status === 'verified')
                            <span class="rv-verified"><i class="bi bi-patch-check-fill"></i> Verified</span>
                        @endif
                    </span>
                </span>
                <span class="rv-score-pill">
                    <i class="bi bi-star-fill"></i>
                    {{ $rating['cnt'] ? number_format($rating['avg'], 1) : '—' }}
                    <small>{{ $rating['cnt'] }} review{{ $rating['cnt'] !== 1 ? 's' : '' }}</small>
                </span>
            </a>
            <div class="text-center mt-3">
                <h1 class="page-hero-title mb-1">Employee Reviews</h1>
                <p class="page-hero-subtitle mb-0">Honest experiences shared by candidates who worked with {{ $company->name }}</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width: 860px">

        {{-- ═══ Rating summary with distribution bars ═══ --}}
        <div class="cp-card rv-summary mb-4">
            <div class="rv-summary-grid">
                <div class="rv-summary-score">
                    <div class="rv-score-ring" style="--pct: {{ $rating['cnt'] ? min(100, round($rating['avg'] / 5 * 100)) : 0 }}">
                        <div class="rv-score-num">{{ $rating['cnt'] ? number_format($rating['avg'], 1) : '—' }}</div>
                        <div class="rv-score-out">/ 5</div>
                    </div>
                    <div class="cp-rating-stars mt-2">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="bi bi-star{{ $rating['cnt'] && $i <= round($rating['avg']) ? '-fill' : '' }}"></i>
                        @endfor
                    </div>
                    <div class="text-muted small mt-1">Based on {{ $rating['cnt'] }} review{{ $rating['cnt'] !== 1 ? 's' : '' }}</div>
                </div>
                <div class="rv-summary-bars">
                    @for($i = 5; $i >= 1; $i--)
                        @php
                            $cnt = (int) ($ratingDist[$i] ?? 0);
                            $pct = $rating['cnt'] ? round($cnt / $rating['cnt'] * 100) : 0;
                        @endphp
                        <div class="cp-bar-row">
                            <span class="cp-bar-label">{{ $i }} <i class="bi bi-star-fill"></i></span>
                            <div class="cp-bar"><div class="cp-bar-fill" style="width: {{ $pct }}%"></div></div>
                            <span class="cp-bar-count">{{ $cnt }}</span>
                        </div>
                    @endfor
                    <p class="text-muted small mb-0 mt-2"><i class="bi bi-shield-check me-1 text-success"></i>Reviews are submitted by registered candidates and published after moderation.</p>
                </div>
            </div>
        </div>

        {{-- Write a review --}}
        @auth
        @if(auth()->user()->isCandidate())
        <div class="cp-card rv-write mb-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="rv-write-icon"><i class="bi bi-pencil-square"></i></span>
                <div>
                    <h3 class="cp-card-title mb-0">Share your experience</h3>
                    <div class="text-muted small">Help other candidates make better career choices</div>
                </div>
            </div>
            <form method="POST" action="{{ route('companies.review.store', $company) }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="rvRating">Your rating</label>
                        <select name="rating" id="rvRating" class="form-select" required>
                            <option value="">Select rating</option>
                            @for($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} ★ — {{ ['','Poor','Fair','Good','Very good','Excellent'][$i] }}</option>@endfor
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold" for="rvTitle">Review title</label>
                        <input id="rvTitle" name="title" class="form-control" placeholder="Sum it up in a line" required maxlength="150">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold" for="rvBody">Your review</label>
                        <textarea id="rvBody" name="review" class="form-control" rows="4" placeholder="Your experience working with {{ $company->name }}…" required maxlength="3000"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-success" for="rvPros"><i class="bi bi-hand-thumbs-up me-1"></i>Pros <span class="text-muted fw-normal">(optional)</span></label>
                        <input id="rvPros" name="pros" class="form-control" placeholder="What went well?" maxlength="1000">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-danger" for="rvCons"><i class="bi bi-hand-thumbs-down me-1"></i>Cons <span class="text-muted fw-normal">(optional)</span></label>
                        <input id="rvCons" name="cons" class="form-control" placeholder="What could improve?" maxlength="1000">
                    </div>
                    <div class="col-12 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_anonymous" id="rvAnon" value="1">
                            <label class="form-check-label small" for="rvAnon"><i class="bi bi-incognito me-1"></i>Post anonymously</label>
                        </div>
                        <button class="btn btn-primary"><i class="bi bi-send me-1"></i>Submit Review</button>
                    </div>
                </div>
            </form>
        </div>
        @endif
        @else
        <div class="rv-cta-card mb-4">
            <div class="d-flex align-items-center gap-3">
                <span class="rv-write-icon"><i class="bi bi-chat-square-heart"></i></span>
                <div>
                    <strong>Worked with {{ $company->name }}?</strong>
                    <div class="text-muted small">Sign in as a candidate to share your experience.</div>
                </div>
            </div>
            <a href="{{ route('login') }}" class="btn btn-primary"><i class="bi bi-box-arrow-in-right me-1"></i>Sign In</a>
        </div>
        @endauth

        {{-- ═══ Reviews list ═══ --}}
        @if($reviews->count())
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="fw-bold mb-0">All reviews <span class="text-muted fw-normal small">({{ $reviews->total() }})</span></h5>
            <span class="text-muted small"><i class="bi bi-sort-down me-1"></i>Newest first</span>
        </div>
        @endif
        <div class="cp-reviews-list">
            @forelse($reviews as $review)
            <div class="cp-review rv-card">
                <div class="d-flex align-items-center gap-3">
                    @if($review->is_anonymous)
                        <div class="cp-review-avatar"><i class="bi bi-incognito"></i></div>
                    @elseif($review->user?->avatar)
                        <img src="{{ asset('storage/'.$review->user->avatar) }}" class="cp-review-avatar" alt="{{ $review->user->name }} avatar" loading="lazy">
                    @else
                        <div class="cp-review-avatar cp-review-avatar-fallback">{{ strtoupper(substr($review->user?->name ?? 'A', 0, 1)) }}</div>
                    @endif
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold">{{ $review->is_anonymous ? 'Anonymous Candidate' : $review->user?->name }}</div>
                        <div class="text-muted xsmall">{{ $review->created_at->format('M d, Y') }}</div>
                    </div>
                    <span class="rv-rate-chip rv-rate-{{ min(5, max(1, (int) $review->rating)) }}">
                        <i class="bi bi-star-fill"></i> {{ $review->rating }}.0
                    </span>
                </div>
                <div class="fw-semibold mt-3">{{ $review->title }}</div>
                <p class="cp-review-text">{{ $review->review }}</p>
                @if($review->pros || $review->cons)
                <div class="rv-proscons">
                    @if($review->pros)<div class="rv-pro"><i class="bi bi-hand-thumbs-up-fill"></i><div><small class="rv-pc-label">Pros</small>{{ $review->pros }}</div></div>@endif
                    @if($review->cons)<div class="rv-con"><i class="bi bi-hand-thumbs-down-fill"></i><div><small class="rv-pc-label">Cons</small>{{ $review->cons }}</div></div>@endif
                </div>
                @endif
            </div>
            @empty
            <div class="rv-empty">
                <span class="rv-empty-icon"><i class="bi bi-chat-square-heart"></i></span>
                <h6 class="mt-3 fw-bold">No reviews yet</h6>
                <p class="text-muted small mb-0">Be the first to share your experience working with {{ $company->name }}.</p>
            </div>
            @endforelse
        </div>
        <div class="mt-4 d-flex justify-content-center">{{ $reviews->links() }}</div>
    </div>
</section>

@push('styles')
<style>
    /* ── Reviews page — hero ── */
    .rv-hero { padding-bottom: 3.2rem; }
    .rv-hero-wrap { max-width: 720px; margin: 0 auto; }
    .rv-company-card {
        display: flex; align-items: center; gap: .95rem;
        background: #fff; border: 1px solid var(--border); border-radius: 16px;
        padding: .85rem 1.1rem; text-decoration: none; color: inherit;
        box-shadow: var(--shadow-sm); transition: box-shadow .2s, transform .2s, border-color .2s;
    }
    .rv-company-card:hover { box-shadow: var(--shadow-lg); transform: translateY(-2px); border-color: rgba(36,71,245,.35); color: inherit; }
    .rv-company-logo {
        width: 52px; height: 52px; border-radius: 12px; object-fit: contain;
        background: #fff; border: 1px solid var(--border); padding: 4px; flex-shrink: 0;
    }
    .rv-company-initial {
        display: inline-flex; align-items: center; justify-content: center;
        background: var(--gradient); color: #fff; font-weight: 800; font-size: 1.3rem; border: none;
    }
    .rv-company-info { display: flex; flex-direction: column; min-width: 0; }
    .rv-company-name { font-weight: 800; font-size: 1.05rem; color: var(--text-primary); }
    .rv-company-meta { font-size: .8rem; color: var(--text-secondary); display: flex; gap: .8rem; flex-wrap: wrap; align-items: center; }
    .rv-company-meta i { margin-right: .15rem; }
    .rv-verified { color: var(--success); font-weight: 600; }
    .rv-score-pill {
        margin-left: auto; flex-shrink: 0; text-align: center;
        background: linear-gradient(135deg, #FFF7ED, #FFEDD5); border: 1px solid #FED7AA;
        border-radius: 12px; padding: .5rem .95rem; font-weight: 800; font-size: 1.15rem;
        color: #C2410C; line-height: 1.1;
    }
    .rv-score-pill i { color: #F59E0B; font-size: .95rem; }
    .rv-score-pill small { display: block; font-size: .68rem; font-weight: 600; color: #9A3412; }

    /* ── Summary card: score ring + dist bars ── */
    .rv-summary { border: 1px solid var(--border); }
    .rv-summary-grid { display: grid; grid-template-columns: 170px 1fr; gap: 2rem; align-items: center; }
    .rv-summary-score { text-align: center; }
    .rv-score-ring {
        width: 120px; height: 120px; margin: 0 auto; border-radius: 50%;
        background: conic-gradient(#F59E0B calc(var(--pct) * 1%), #EEEAF9 0);
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        position: relative;
    }
    .rv-score-ring::before { content: ''; position: absolute; inset: 10px; background: #fff; border-radius: 50%; }
    .rv-score-num { position: relative; font-size: 2rem; font-weight: 800; color: var(--text-primary); line-height: 1; }
    .rv-score-out { position: relative; font-size: .78rem; color: var(--text-muted); }
    .rv-summary-bars .cp-bar-row { margin-bottom: .45rem; }
    .rv-summary-bars .cp-bar { height: 10px; background: #F0EEF9; }
    .rv-summary-bars .cp-bar-fill { background: linear-gradient(90deg, #FBBF24, #F59E0B); }

    /* ── Write review / guest CTA ── */
    .rv-write { border: 1px solid #DCD6FB; background: linear-gradient(135deg, #FBFAFF, #fff); }
    .rv-write-icon {
        width: 44px; height: 44px; border-radius: 12px; flex-shrink: 0;
        display: inline-flex; align-items: center; justify-content: center;
        background: var(--gradient); color: #fff; font-size: 1.15rem;
    }
    .rv-cta-card {
        display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
        background: linear-gradient(135deg, #F5F3FF, #fff); border: 1px solid #DCD6FB;
        border-radius: 14px; padding: 1.1rem 1.25rem;
    }

    /* ── Review cards ── */
    .rv-card { transition: border-color .2s, box-shadow .2s, transform .2s; }
    .rv-card:hover { border-color: rgba(36,71,245,.35); box-shadow: var(--shadow-md); transform: translateY(-1px); }
    .rv-rate-chip {
        flex-shrink: 0; font-size: .82rem; font-weight: 800; padding: .3rem .7rem; border-radius: 8px;
        display: inline-flex; align-items: center; gap: .3rem;
    }
    .rv-rate-chip i { font-size: .75rem; }
    .rv-rate-5, .rv-rate-4 { background: #DCFCE7; color: #15803D; }
    .rv-rate-3 { background: #FEF9C3; color: #A16207; }
    .rv-rate-2, .rv-rate-1 { background: #FEE2E2; color: #B91C1C; }
    .rv-proscons { margin-top: .9rem; display: grid; grid-template-columns: 1fr 1fr; gap: .7rem; }
    .rv-pro, .rv-con {
        display: flex; gap: .6rem; align-items: flex-start; font-size: .85rem;
        border-radius: 10px; padding: .7rem .85rem; line-height: 1.5;
    }
    .rv-pro { background: #F0FDF4; border: 1px solid #BBF7D0; color: #166534; }
    .rv-con { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; }
    .rv-pro i, .rv-con i { margin-top: .15rem; }
    .rv-pc-label { display: block; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; opacity: .75; }

    /* ── Empty state ── */
    .rv-empty { text-align: center; padding: 3rem 1rem; }
    .rv-empty-icon {
        width: 64px; height: 64px; border-radius: 50%; display: inline-flex;
        align-items: center; justify-content: center; font-size: 1.6rem;
        background: #F0EEFB; color: var(--primary);
    }

    @media (max-width: 576px) {
        .rv-summary-grid { grid-template-columns: 1fr; gap: 1.25rem; }
        .rv-proscons { grid-template-columns: 1fr; }
        .rv-score-pill { padding: .4rem .7rem; font-size: 1rem; }
    }
</style>
@endpush
@endsection
