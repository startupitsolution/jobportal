<?php
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
App\Models\Company::where('status','active')->select('id','name','slug','verification_status','cover_image','logo')->limit(5)->get()
    ->each(fn($c) => print("{$c->id} {$c->slug} | {$c->name} | verified={$c->verification_status} cover=" . ($c->cover_image ? 'Y' : 'N') . " logo=" . ($c->logo ? 'Y' : 'N') . "\n"));
