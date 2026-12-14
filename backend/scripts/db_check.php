<?php
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    Illuminate\Support\Facades\DB::connection()->getPdo();
    echo "DB OK\n";
} catch (Throwable $e) {
    echo "DB FAIL: ".$e->getMessage()."\n";
}

// Quick route smoke: render homepage via HTTP kernel is heavy; just check key models
try {
    echo "Users: ".App\Models\User::count()."\n";
    echo "Jobs: ".App\Models\Job::count()."\n";
    echo "Companies: ".App\Models\Company::count()."\n";
    echo "Plans: ".App\Models\SubscriptionPlan::count()."\n";
} catch (Throwable $e) {
    echo "MODEL FAIL: ".$e->getMessage()."\n";
}
