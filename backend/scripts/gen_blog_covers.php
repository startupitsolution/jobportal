<?php
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// category => [gradient stops, accent, icon glyph (unicode shape drawn as text)]
$themes = [
    'Resume'          => ['#7138E8', '#3155EF', 'M'],
    'Interview'       => ['#0EA5E9', '#6366F1', 'Q'],
    'Salary'          => ['#F59E0B', '#EF4444', 'Rs'],
    'Career Growth'   => ['#13B8A6', '#0EA5E9', '↑'],
];
$default = ['#8B5CF6', '#EC4899', '★'];

$dir = storage_path('app/public/blog-covers');
if (!is_dir($dir)) mkdir($dir, 0755, true);

$blogs = App\Models\Blog::whereNull('cover_image')->get();
foreach ($blogs as $blog) {
    [$c1, $c2, $glyph] = $themes[$blog->category] ?? $default;
    $cat = $blog->category ?? 'Career';
    $title = $blog->title;
    // wrap title to ~28 chars per line, max 3 lines
    $words = explode(' ', $title); $lines = []; $cur = '';
    foreach ($words as $w) {
        if (strlen($cur . ' ' . $w) > 30 && $cur !== '') { $lines[] = $cur; $cur = $w; }
        else { $cur = trim($cur . ' ' . $w); }
    }
    if ($cur !== '') $lines[] = $cur;
    $lines = array_slice($lines, 0, 3);

    $titleSvg = '';
    $y = 330;
    foreach (array_reverse($lines) as $line) {
        $titleSvg = '<text x="60" y="' . $y . '" font-family="Segoe UI, Arial, sans-serif" font-size="34" font-weight="700" fill="#ffffff">'
            . htmlspecialchars($line) . '</text>' . $titleSvg;
        $y -= 44;
    }

    $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="450" viewBox="0 0 800 450">
  <defs>
    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{$c1}"/><stop offset="1" stop-color="{$c2}"/>
    </linearGradient>
    <radialGradient id="r" cx="0.85" cy="0.15" r="0.9">
      <stop offset="0" stop-color="#ffffff" stop-opacity="0.18"/><stop offset="1" stop-color="#ffffff" stop-opacity="0"/>
    </radialGradient>
  </defs>
  <rect width="800" height="450" fill="url(#g)"/>
  <rect width="800" height="450" fill="url(#r)"/>
  <circle cx="700" cy="80" r="140" fill="#ffffff" opacity="0.07"/>
  <circle cx="90" cy="400" r="110" fill="#ffffff" opacity="0.06"/>
  <rect x="60" y="60" rx="20" ry="20" width="190" height="52" fill="#ffffff" opacity="0.16"/>
  <text x="155" y="96" font-family="Segoe UI, Arial, sans-serif" font-size="24" font-weight="600" fill="#ffffff" text-anchor="middle">{$cat}</text>
  <circle cx="640" cy="330" r="90" fill="#ffffff" opacity="0.10"/>
  <text x="640" y="372" font-family="Segoe UI, Arial, sans-serif" font-size="110" font-weight="800" fill="#ffffff" text-anchor="middle" opacity="0.9">{$glyph}</text>
  {$titleSvg}
  <text x="60" y="410" font-family="Segoe UI, Arial, sans-serif" font-size="18" fill="#ffffff" opacity="0.75">JobPortal — Career Blog</text>
</svg>
SVG;

    $file = 'blog-covers/' . $blog->slug . '.svg';
    file_put_contents(storage_path('app/public/' . $file), $svg);
    $blog->update(['cover_image' => $file]);
    echo "OK #{$blog->id} {$blog->slug} -> {$file}\n";
}
echo "Done. " . $blogs->count() . " covers generated.\n";
