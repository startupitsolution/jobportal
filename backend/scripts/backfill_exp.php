<?php
$profiles = App\Models\CandidateProfile::with('experiences')->get();
foreach ($profiles as $p) { $p->update(['total_experience_years' => $p->totalExperienceYears()]); }
echo 'backfilled:'.$profiles->count().PHP_EOL;
