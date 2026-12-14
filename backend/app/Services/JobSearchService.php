<?php

namespace App\Services;

use App\Models\Job;
use Illuminate\Database\Eloquent\Builder;

class JobSearchService
{
    public function search(array $filters): Builder
    {
        $query = Job::query()
            ->with(['company', 'city', 'jobType', 'workMode', 'skills', 'experienceLevel', 'category'])
            ->published();

        // Keyword / title / skill search
        if (!empty($filters['q'])) {
            $q = trim($filters['q']);
            $query->where(function (Builder $qb) use ($q) {
                $qb->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('skills', fn ($s) => $s->where('name', 'like', "%{$q}%"));
            });
        }

        if (!empty($filters['title'])) {
            $query->where('title', 'like', '%' . $filters['title'] . '%');
        }

        if (!empty($filters['company'])) {
            $query->whereHas('company', fn ($c) => $c->where('name', 'like', '%' . $filters['company'] . '%'));
        }

        if (!empty($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        // Categories (multi)
        if (!empty($filters['categories'])) {
            $cats = is_array($filters['categories']) ? $filters['categories'] : [$filters['categories']];
            $query->whereIn('job_category_id', $cats);
        }

        if (!empty($filters['category'])) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $filters['category'])
                ->orWhere('id', $filters['category']));
        }

        if (!empty($filters['industry'])) {
            $query->whereHas('industry', fn ($i) => $i->where('slug', $filters['industry'])
                ->orWhere('id', $filters['industry']));
        }

        // Location
        if (!empty($filters['location'])) {
            $loc = trim($filters['location']);
            $query->where(function (Builder $qb) use ($loc) {
                $qb->where('location_text', 'like', "%{$loc}%")
                    ->orWhereHas('city', fn ($c) => $c->where('name', 'like', "%{$loc}%"))
                    ->orWhereHas('state', fn ($s) => $s->where('name', 'like', "%{$loc}%"));
            });
        }

        if (!empty($filters['city_id'])) $query->where('city_id', $filters['city_id']);
        if (!empty($filters['state_id'])) $query->where('state_id', $filters['state_id']);
        if (!empty($filters['country_id'])) $query->where('country_id', $filters['country_id']);

        // Job types / work modes (multi)
        if (!empty($filters['job_types'])) {
            $types = is_array($filters['job_types']) ? $filters['job_types'] : [$filters['job_types']];
            $query->whereIn('job_type_id', $types);
        }
        if (!empty($filters['work_modes'])) {
            $modes = is_array($filters['work_modes']) ? $filters['work_modes'] : [$filters['work_modes']];
            $query->whereIn('work_mode_id', $modes);
        }

        // Salary range (annual minor check against salary_min/max overlap)
        if (!empty($filters['min_salary'])) {
            $query->where('salary_max', '>=', (float) $filters['min_salary']);
        }
        if (!empty($filters['max_salary'])) {
            $query->where('salary_min', '<=', (float) $filters['max_salary']);
        }

        // Experience level
        if (!empty($filters['experience_levels'])) {
            $levels = is_array($filters['experience_levels']) ? $filters['experience_levels'] : [$filters['experience_levels']];
            $query->whereIn('experience_level_id', $levels);
        }

        if (!empty($filters['qualification'])) {
            $query->where('qualification_id', $filters['qualification']);
        }

        // Skills
        if (!empty($filters['skills'])) {
            $skillIds = is_array($filters['skills']) ? $filters['skills'] : explode(',', $filters['skills']);
            $query->whereHas('skills', fn ($s) => $s->whereIn('skills.id', $skillIds));
        }

        // Date posted
        if (!empty($filters['posted_within'])) {
            $days = (int) $filters['posted_within'];
            if ($days > 0) {
                $query->where('published_at', '>=', now()->subDays($days));
            }
        }

        // Flags
        if (!empty($filters['is_remote']) || !empty($filters['remote'])) {
            $query->where('is_remote', true);
        }
        if (!empty($filters['fresher'])) {
            $query->where('is_fresher_friendly', true);
        }
        if (!empty($filters['internship'])) {
            $query->where('is_internship', true);
        }
        if (!empty($filters['featured'])) {
            $query->where('is_featured', true);
        }
        if (!empty($filters['verified_company'])) {
            $query->whereHas('company', fn ($c) => $c->where('verification_status', 'verified'));
        }

        // Sorting
        match ($filters['sort'] ?? 'relevance') {
            'latest' => $query->orderByDesc('published_at'),
            'highest_salary' => $query->orderByDesc('salary_max'),
            'lowest_salary' => $query->orderBy('salary_min'),
            'popular' => $query->orderByDesc('applications_count')->orderByDesc('views_count'),
            default => $query->orderByDesc('is_featured')->orderByDesc('published_at'),
        };

        return $query;
    }
}
