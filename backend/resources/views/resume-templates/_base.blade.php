@php
    $variant = $variant ?? 'modern';
    $p = $data['personal'] ?? [];
    $primary = $theme['primary'] ?? '#7138E8';
    $accent = $theme['accent'] ?? '#3155EF';
    $name = $p['name'] ?? 'Candidate';
    $headline = $p['headline'] ?? '';
    $contact = array_filter([$p['email'] ?? null, $p['phone'] ?? null, $p['location'] ?? null, $p['linkedin'] ?? null, $p['portfolio'] ?? null]);
    $summary = $data['summary'] ?? '';
    $experience = $data['experience'] ?? [];
    $education = $data['education'] ?? [];
    $skills = $data['skills'] ?? [];
    $projects = $data['projects'] ?? [];
    $certifications = $data['certifications'] ?? [];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{{ $name }} - Resume</title>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Segoe UI', Arial, sans-serif; color: #2d2d2d; font-size: 11pt; line-height: 1.5; }
    .page { max-width: 800px; margin: 0 auto; padding: 40px; }
    .header { margin-bottom: 24px; }
    .header h1 { font-size: 26pt; color: {{ $primary }}; margin-bottom: 4px; }
    .header .headline { font-size: 13pt; color: {{ $accent }}; margin-bottom: 8px; }
    .header .contact { font-size: 9pt; color: #666; }
    .header .contact span { margin-right: 12px; }
    .section { margin-bottom: 20px; }
    .section-title { font-size: 12pt; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: {{ $primary }}; border-bottom: 2px solid {{ $primary }}; padding-bottom: 4px; margin-bottom: 10px; }
    .item { margin-bottom: 12px; }
    .item-title { font-weight: 700; }
    .item-meta { color: #666; font-size: 10pt; font-style: italic; }
    .item-desc { font-size: 10pt; color: #444; margin-top: 2px; }
    .skills-list { display: flex; flex-wrap: wrap; gap: 6px; }
    .skill-tag { background: #f0f0f0; border: 1px solid #ddd; padding: 3px 10px; border-radius: 12px; font-size: 9pt; }

    /* Variant: modern — sidebar layout */
    body.variant-modern .page { display: grid; grid-template-columns: 240px 1fr; gap: 30px; }
    body.variant-modern .sidebar { background: #f8f7ff; padding: 30px 20px; border-radius: 8px; }
    body.variant-modern .sidebar .header h1 { font-size: 20pt; }
    body.variant-modern .main { padding-top: 10px; }
    body.variant-modern .section-title { border-bottom-color: {{ $accent }}; color: {{ $accent }}; }

    /* Variant: professional — clean corporate */
    body.variant-professional .header { border-bottom: 3px solid {{ $primary }}; padding-bottom: 16px; }
    body.variant-professional .header h1 { color: #1a1a2e; }
    body.variant-professional .section-title { color: #1a1a2e; border-bottom-color: #1a1a2e; }

    /* Variant: minimal — ultra clean */
    body.variant-minimal .header h1 { color: #111; font-weight: 300; }
    body.variant-minimal .section-title { color: #111; border-bottom: 1px solid #ccc; font-weight: 400; }
    body.variant-minimal .skill-tag { background: none; border: none; padding: 0; }

    /* Variant: creative — bold accent */
    body.variant-creative .header { background: {{ $primary }}; color: #fff; padding: 30px; border-radius: 8px; margin-bottom: 24px; }
    body.variant-creative .header h1 { color: #fff; }
    body.variant-creative .header .headline, body.variant-creative .header .contact { color: #e0d9ff; }
    body.variant-creative .section-title { color: {{ $accent }}; border-bottom-color: {{ $accent }}; }

    /* Variant: executive — formal */
    body.variant-executive .header { text-align: center; margin-bottom: 30px; }
    body.variant-executive .header h1 { font-size: 28pt; color: #111; }
    body.variant-executive .section-title { text-align: center; border-bottom: none; color: #111; font-size: 13pt; letter-spacing: 3px; }
    body.variant-executive .section { border-top: 1px solid #ddd; padding-top: 12px; }

    /* Variant: fresher — friendly */
    body.variant-fresher .header { background: linear-gradient(135deg, {{ $primary }}, {{ $accent }}); color: #fff; padding: 24px; border-radius: 12px; margin-bottom: 20px; }
    body.variant-fresher .header h1 { color: #fff; font-size: 22pt; }
    body.variant-fresher .header .headline, body.variant-fresher .header .contact { color: #fff; opacity: .9; }
    body.variant-fresher .section-title { color: {{ $primary }}; }

    /* Variant: technical — monospace accents */
    body.variant-technical .header h1 { font-family: 'Courier New', monospace; color: #0d3b66; }
    body.variant-technical .section-title { font-family: 'Courier New', monospace; color: #0d3b66; border-bottom: 1px dashed #0d3b66; }
    body.variant-technical .skill-tag { font-family: 'Courier New', monospace; background: #e8f4f8; border-color: #b8dce8; }

    /* Variant: ats-friendly — plain text */
    body.variant-ats-friendly { font-family: Arial, sans-serif; }
    body.variant-ats-friendly .page { padding: 20px; max-width: 700px; }
    body.variant-ats-friendly .header h1 { font-size: 18pt; color: #000; }
    body.variant-ats-friendly .section-title { font-size: 11pt; color: #000; border-bottom: 1px solid #000; }
    body.variant-ats-friendly .skill-tag { background: none; border: none; padding: 0; margin-right: 8px; }

    /* Variant: corporate — structured */
    body.variant-corporate .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid {{ $primary }}; padding-bottom: 16px; }
    body.variant-corporate .header h1 { font-size: 22pt; }
    body.variant-corporate .section-title { color: {{ $primary }}; }

    /* Variant: designer — artistic */
    body.variant-designer .header { border-left: 6px solid {{ $accent }}; padding-left: 20px; margin-bottom: 24px; }
    body.variant-designer .header h1 { font-size: 30pt; color: {{ $primary }}; }
    body.variant-designer .section-title { color: {{ $accent }}; border-bottom: 3px solid {{ $accent }}; }

    @media print { .page { padding: 20px; } }
</style>
</head>
<body class="variant-{{ $variant }}">
@php $isSidebar = $variant === 'modern'; @endphp
<div class="page">
    @if($isSidebar)
    <aside class="sidebar">
        <div class="header">
            <h1>{{ $name }}</h1>
            @if($headline)<div class="headline">{{ $headline }}</div>@endif
            <div class="contact">
                @foreach($contact as $c)<div>{{ $c }}</div>@endforeach
            </div>
        </div>
        @if(count($skills))
        <div class="section"><div class="section-title">Skills</div>
            <div class="skills-list">@foreach($skills as $s)<span class="skill-tag">{{ $s }}</span>@endforeach</div>
        </div>
        @endif
    </aside>
    <main class="main">
    @else
    <header class="header">
        <h1>{{ $name }}</h1>
        @if($headline)<div class="headline">{{ $headline }}</div>@endif
        <div class="contact">@foreach($contact as $c)<span>{{ $c }}</span>@endforeach</div>
    </header>
    <main>
    @endif

    @if($summary)
    <div class="section"><div class="section-title">Summary</div><p>{{ $summary }}</p></div>
    @endif

    @if(count($experience))
    <div class="section"><div class="section-title">Experience</div>
        @foreach($experience as $exp)
        <div class="item">
            <div class="item-title">{{ $exp['title'] ?? '' }}@if(!empty($exp['company'])) — {{ $exp['company'] }}@endif</div>
            @if(!empty($exp['start']) || !empty($exp['end']))<div class="item-meta">{{ $exp['start'] ?? '' }} — {{ $exp['end'] ?? '' }}</div>@endif
            @if(!empty($exp['description']))<div class="item-desc">{{ $exp['description'] }}</div>@endif
        </div>
        @endforeach
    </div>
    @endif

    @if(count($education))
    <div class="section"><div class="section-title">Education</div>
        @foreach($education as $edu)
        <div class="item">
            <div class="item-title">{{ $edu['degree'] ?? '' }}@if(!empty($edu['field'])) — {{ $edu['field'] }}@endif</div>
            <div class="item-meta">{{ $edu['institution'] ?? '' }}@if(!empty($edu['year'])) · {{ $edu['year'] }}@endif</div>
        </div>
        @endforeach
    </div>
    @endif

    @if(!$isSidebar && count($skills))
    <div class="section"><div class="section-title">Skills</div>
        <div class="skills-list">@foreach($skills as $s)<span class="skill-tag">{{ $s }}</span>@endforeach</div>
    </div>
    @endif

    @if(count($projects))
    <div class="section"><div class="section-title">Projects</div>
        @foreach($projects as $proj)
        <div class="item">
            <div class="item-title">{{ $proj['title'] ?? '' }}</div>
            @if(!empty($proj['description']))<div class="item-desc">{{ $proj['description'] }}</div>@endif
            @if(!empty($proj['url']))<div class="item-meta">{{ $proj['url'] }}</div>@endif
        </div>
        @endforeach
    </div>
    @endif

    @if(count($certifications))
    <div class="section"><div class="section-title">Certifications</div>
        @foreach($certifications as $cert)
        <div class="item">
            <div class="item-title">{{ $cert['name'] ?? '' }}</div>
            <div class="item-meta">{{ $cert['organization'] ?? '' }}@if(!empty($cert['year'])) · {{ $cert['year'] }}@endif</div>
        </div>
        @endforeach
    </div>
    @endif
    </main>
</div>
</body>
</html>
