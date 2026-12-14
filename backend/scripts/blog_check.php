<?php
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

App\Models\Blog::select('id','title','category','cover_image','featured_image','status')->get()
    ->each(fn($b) => print("#{$b->id} [{$b->status}] {$b->category} | {$b->title}\n   cover=" . var_export($b->cover_image, true) . " featured=" . var_export($b->featured_image, true) . "\n"));
