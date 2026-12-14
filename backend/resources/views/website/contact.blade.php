@extends('layouts.website')
@section('title', 'Contact Us')
@section('meta_description', 'Get in touch with the ' . \App\Models\Setting::get('site_name', 'JobPortal') . ' team — support, partnerships and general enquiries.')

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="hero-eyebrow">We're here to help</span>
        <h1 class="page-hero-title">Contact Us</h1>
        <p class="page-hero-subtitle">Questions, feedback or partnership enquiries — send us a message and we'll get back to you.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="max-width:800px;margin:0 auto 1.5rem">
            <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif
        @if($errors->any())
        <div class="alert alert-danger" role="alert" style="max-width:800px;margin:0 auto 1.5rem">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>Please fix the errors below and try again.
        </div>
        @endif

        <div class="row g-4">
            {{-- ═══ INFO ═══ --}}
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-body p-4">
                        <h5 class="card-title mb-4">Get in touch</h5>

                        <div class="contact-item">
                            <i class="bi bi-geo-alt-fill"></i>
                            <div><strong>Address</strong><div class="text-muted">{{ \App\Models\Setting::get('contact_address', 'Startup IT Solution, India') }}</div></div>
                        </div>
                        <div class="contact-item">
                            <i class="bi bi-envelope-fill"></i>
                            <div><strong>Email</strong><div class="text-muted">{{ \App\Models\Setting::get('contact_email', 'support@jobportal.local') }}</div></div>
                        </div>
                        <div class="contact-item">
                            <i class="bi bi-telephone-fill"></i>
                            <div><strong>Phone</strong><div class="text-muted">{{ \App\Models\Setting::get('contact_phone', '+91 00000 00000') }}</div></div>
                        </div>
                        <div class="contact-item">
                            <i class="bi bi-clock-fill"></i>
                            <div><strong>Hours</strong><div class="text-muted">Mon–Fri, 9 AM – 6 PM IST</div></div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            @foreach(['facebook_url' => 'facebook', 'twitter_url' => 'twitter-x', 'linkedin_url' => 'linkedin', 'instagram_url' => 'instagram', 'youtube_url' => 'youtube'] as $k => $icon)
                                @if(\App\Models\Setting::get($k))<a href="{{ \App\Models\Setting::get($k) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-icon" aria-label="{{ ucfirst($icon) }}"><i class="bi bi-{{ $icon }}"></i></a>@endif
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">Looking for quick answers?</h6>
                        <div class="d-grid gap-2">
                            <a href="{{ route('faqs') }}" class="btn btn-outline-primary btn-sm text-start"><i class="bi bi-question-circle me-2"></i>Frequently asked questions</a>
                            <a href="{{ route('help') }}" class="btn btn-outline-primary btn-sm text-start"><i class="bi bi-life-preserver me-2"></i>Help center</a>
                            <a href="{{ route('career-resources') }}" class="btn btn-outline-primary btn-sm text-start"><i class="bi bi-journal-bookmark me-2"></i>Career resources</a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ FORM ═══ --}}
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-body p-4 p-lg-5">
                        <h5 class="card-title mb-1">Send us a message</h5>
                        <p class="text-muted small mb-4">We typically respond within one business day.</p>
                        <form method="POST" action="{{ route('contact.submit') }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                                    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required maxlength="150" autocomplete="name">
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required maxlength="255" autocomplete="email">
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="tel" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" maxlength="20" autocomplete="tel">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="subject" class="form-label">Subject</label>
                                    <input type="text" id="subject" name="subject" class="form-control @error('subject') is-invalid @enderror" value="{{ old('subject') }}" maxlength="200">
                                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                                    <textarea id="message" name="message" class="form-control @error('message') is-invalid @enderror" rows="6" required maxlength="5000">{{ old('message') }}</textarea>
                                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-send me-1"></i>Send Message</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
