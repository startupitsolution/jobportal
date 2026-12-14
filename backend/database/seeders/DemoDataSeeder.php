<?php

namespace Database\Seeders;

use App\Models\CandidateProfile;
use App\Models\City;
use App\Models\Company;
use App\Models\CompanyMember;
use App\Models\EmployerProfile;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Models\Qualification;
use App\Models\Resume;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use App\Models\WorkMode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo data for LOCAL development/testing only.
 * Never run this seeder in production.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->warn('DemoDataSeeder skipped in production.');
            return;
        }

        $candidateRole = Role::where('name', 'candidate')->first();
        $employerRole = Role::where('name', 'employer')->first();

        // ── Companies & employers ────────────────────────────────────
        $companies = [
            ['TechNova Solutions', 'Information Technology', 'Innovative software product company building SaaS platforms.'],
            ['CloudSphere Inc', 'Information Technology', 'Cloud infrastructure and DevOps consulting firm.'],
            ['DataDrive Analytics', 'Information Technology', 'Big data and AI analytics company.'],
            ['FinEdge Capital', 'Banking & Finance', 'Fintech startup modernizing payments.'],
            ['HealthFirst Medical', 'Healthcare & Pharma', 'Healthcare services and telemedicine provider.'],
            ['EduLearn Academy', 'Education & E-Learning', 'Online learning platform for professional skills.'],
            ['ShopVerse Retail', 'E-Commerce & Retail', 'Fast-growing e-commerce marketplace.'],
            ['DesignMinds Studio', 'Media & Entertainment', 'Creative design and branding studio.'],
        ];

        $employerUsers = [];
        foreach ($companies as $i => [$name, $industryName, $desc]) {
            $industry = Industry::where('name', $industryName)->first();
            $company = Company::firstOrCreate(['name' => $name], [
                'slug' => Str::slug($name),
                'industry_id' => $industry?->id,
                'description' => $desc,
                'company_size' => ['1-10', '11-50', '51-200', '201-500', '500+'][$i % 5],
                'established_year' => 2010 + $i,
                'website' => 'https://' . Str::slug($name) . '.example.com',
                'email' => 'careers@' . Str::slug($name) . '.example.com',
                'phone' => '+91 9000' . str_pad($i, 6, '0'),
                'headquarters' => ['Bangalore', 'Mumbai', 'Hyderabad', 'Chennai'][$i % 4],
                'verification_status' => $i < 6 ? 'verified' : 'pending',
                'verified_at' => $i < 6 ? now() : null,
                'is_featured' => $i < 4,
                'status' => 'active',
            ]);

            $email = 'employer' . ($i + 1) . '@' . Str::slug($name) . '.example.com';
            $user = User::firstOrCreate(['email' => $email], [
                'name' => explode(' ', $name)[0] . ' HR',
                'password' => Hash::make('Employer@123'),
                'user_type' => 'employer',
                'status' => 'active',
                'email_verified_at' => now(),
            ]);
            $user->roles()->syncWithoutDetaching([$employerRole->id]);
            EmployerProfile::firstOrCreate(['user_id' => $user->id], [
                'company_id' => $company->id, 'designation' => 'HR Manager', 'is_owner' => true,
            ]);
            CompanyMember::firstOrCreate(['company_id' => $company->id, 'user_id' => $user->id], [
                'role' => 'owner', 'joined_at' => now(),
            ]);
            $employerUsers[] = $user;
        }

        // ── Jobs ─────────────────────────────────────────────────────
        $jobsData = [
            ['Senior Laravel Developer', 'IT & Software', 'Full Time', 'Hybrid', 'Bangalore', [12, 18], 3, ['Laravel', 'PHP', 'MySQL', 'Redis', 'REST API']],
            ['Flutter Developer', 'IT & Software', 'Full Time', 'Remote', null, [8, 15], 2, ['Flutter', 'Dart', 'REST API', 'Git']],
            ['React Frontend Engineer', 'IT & Software', 'Full Time', 'On-site', 'Mumbai', [10, 16], 2, ['React', 'JavaScript', 'TypeScript', 'Tailwind CSS']],
            ['DevOps Engineer', 'IT & Software', 'Full Time', 'Hybrid', 'Hyderabad', [14, 22], 4, ['AWS', 'Docker', 'Kubernetes', 'CI/CD', 'Terraform']],
            ['Python Data Scientist', 'IT & Software', 'Full Time', 'Remote', null, [15, 25], 3, ['Python', 'Machine Learning', 'Data Analysis', 'SQL']],
            ['UI/UX Designer', 'Design & Creative', 'Full Time', 'Hybrid', 'Pune', [6, 12], 2, ['Figma', 'Adobe XD', 'UI/UX', 'Prototyping']],
            ['Digital Marketing Manager', 'Sales & Marketing', 'Full Time', 'On-site', 'Mumbai', [8, 14], 4, ['SEO', 'Google Ads', 'Facebook Ads', 'Email Marketing']],
            ['Financial Analyst', 'Finance & Accounting', 'Full Time', 'On-site', 'Mumbai', [7, 12], 2, ['Excel', 'Financial Modeling', 'SAP', 'Data Analysis']],
            ['HR Executive', 'Human Resources', 'Full Time', 'On-site', 'Chennai', [4, 7], 1, ['Recruitment', 'Communication', 'Excel']],
            ['Customer Support Executive', 'Customer Service', 'Full Time', 'On-site', 'Bangalore', [3, 5], 0, ['Communication', 'CRM', 'Problem Solving']],
            ['Node.js Backend Developer', 'IT & Software', 'Full Time', 'Remote', null, [10, 18], 3, ['Node.js', 'JavaScript', 'MongoDB', 'REST API']],
            ['Junior PHP Developer', 'IT & Software', 'Full Time', 'On-site', 'Kochi', [3, 5], 0, ['PHP', 'Laravel', 'MySQL', 'HTML', 'CSS']],
            ['Business Development Manager', 'Sales & Marketing', 'Full Time', 'On-site', 'New Delhi', [9, 15], 4, ['Sales', 'Negotiation', 'CRM', 'Communication']],
            ['QA Automation Engineer', 'IT & Software', 'Full Time', 'Hybrid', 'Bangalore', [8, 14], 2, ['Selenium', 'Java', 'Testing', 'CI/CD']],
            ['Content Writer', 'Design & Creative', 'Part Time', 'Remote', null, [3, 6], 1, ['Content Writing', 'SEO', 'Communication']],
            ['Android Developer Intern', 'IT & Software', 'Internship', 'On-site', 'Bangalore', [1, 2], 0, ['Kotlin', 'Java', 'Android', 'Git']],
            ['Machine Learning Engineer', 'IT & Software', 'Full Time', 'Remote', null, [18, 30], 5, ['Python', 'Machine Learning', 'Deep Learning', 'TensorFlow']],
            ['Graphic Designer', 'Design & Creative', 'Freelance', 'Remote', null, [4, 8], 1, ['Photoshop', 'Illustrator', 'Figma']],
            ['Accountant', 'Finance & Accounting', 'Full Time', 'On-site', 'Ahmedabad', [4, 8], 2, ['Tally', 'Excel', 'Accounting', 'GST']],
            ['Technical Support Engineer', 'Customer Service', 'Full Time', 'Hybrid', 'Hyderabad', [4, 8], 1, ['Troubleshooting', 'Communication', 'Linux']],
        ];

        $skills = Skill::all()->keyBy('name');
        $faker = \Faker\Factory::create('en_IN');

        foreach ($jobsData as $i => [$title, $catName, $typeName, $modeName, $cityName, $salary, $expIdx, $jobSkills]) {
            $company = Company::skip($i % 8)->first();
            $employer = $company->members()->first()?->user ?? $employerUsers[0];
            $category = JobCategory::where('name', $catName)->first() ?? JobCategory::first();
            $city = $cityName ? City::where('name', $cityName)->first() : null;
            $levels = ExperienceLevel::orderBy('sort_order')->get();

            $job = Job::firstOrCreate(['title' => $title, 'company_id' => $company->id], [
                'slug' => Str::slug($title) . '-' . Str::random(6),
                'posted_by' => $employer->id,
                'description' => "We are looking for a talented {$title} to join {$company->name}.\n\n" . $faker->paragraphs(3, true),
                'responsibilities' => "- " . implode("\n- ", $faker->sentences(5)),
                'eligibility_criteria' => $faker->sentence(10),
                'benefits' => json_encode(['Health Insurance', 'Flexible Hours', 'Learning Budget', 'Performance Bonus']),
                'job_category_id' => $category?->id,
                'industry_id' => $company->industry_id,
                'job_type_id' => JobType::where('name', $typeName)->first()?->id,
                'work_mode_id' => WorkMode::where('name', $modeName)->first()?->id,
                'experience_level_id' => $levels[$expIdx]?->id,
                'country_id' => $city?->state?->country_id ?? 1,
                'state_id' => $city?->state_id,
                'city_id' => $city?->id,
                'location_text' => $cityName ?? 'Remote',
                'salary_min' => $salary[0] * 100000,
                'salary_max' => $salary[1] * 100000,
                'salary_currency' => 'INR',
                'vacancies' => rand(1, 8),
                'application_deadline' => now()->addDays(rand(15, 60)),
                'status' => 'active',
                'published_at' => now()->subDays(rand(0, 20)),
                'is_featured' => $i < 6,
                'featured_until' => $i < 6 ? now()->addDays(30) : null,
                'is_remote' => $modeName === 'Remote',
                'is_fresher_friendly' => $expIdx === 0,
                'is_internship' => $typeName === 'Internship',
                'approved_by' => 1,
                'approved_at' => now(),
            ]);

            foreach ($jobSkills as $skillName) {
                if ($skill = $skills->get($skillName)) {
                    $job->skills()->syncWithoutDetaching([$skill->id => ['is_required' => true]]);
                }
            }
        }

        // ── Candidates ───────────────────────────────────────────────
        $candidateNames = [
            'Priya Sharma', 'Rahul Verma', 'Anjali Patel', 'Vikram Singh', 'Sneha Reddy',
            'Arjun Nair', 'Pooja Gupta', 'Karthik Iyer', 'Divya Menon', 'Amit Kumar',
        ];
        $candidateUsers = [];
        foreach ($candidateNames as $i => $name) {
            $user = User::firstOrCreate(['email' => Str::slug($name) . '@example.com'], [
                'name' => $name,
                'password' => Hash::make('Candidate@123'),
                'user_type' => 'candidate',
                'phone' => '+91 98' . str_pad($i, 8, '0'),
                'status' => 'active',
                'email_verified_at' => now(),
            ]);
            $user->roles()->syncWithoutDetaching([$candidateRole->id]);

            $profile = CandidateProfile::firstOrCreate(['user_id' => $user->id], [
                'headline' => ['Software Engineer', 'Designer', 'Data Analyst', 'Marketing Professional'][$i % 4],
                'about' => $faker->paragraph(),
                'current_location' => ['Bangalore', 'Mumbai', 'Chennai', 'Hyderabad', 'Pune'][$i % 5],
                'expected_salary' => rand(5, 20) * 100000,
                'notice_period' => ['Immediate', '15 days', '1 month', '2 months'][$i % 4],
                'preferred_work_mode' => ['on-site', 'remote', 'hybrid'][$i % 3],
                'profile_visibility' => 'registered',
            ]);

            $profile->experiences()->firstOrCreate(['job_title' => 'Software Engineer'], [
                'company_name' => 'Previous Corp',
                'start_date' => now()->subYears(2),
                'is_current' => true,
                'description' => $faker->sentence(12),
            ]);

            $profile->educations()->firstOrCreate(['degree' => 'B.Tech Computer Science'], [
                'institution' => 'Example University',
                'field_of_study' => 'Computer Science',
                'end_year' => 2022,
            ]);

            $skillIds = Skill::inRandomOrder()->take(rand(3, 6))->pluck('id');
            foreach ($skillIds as $sid) {
                $profile->skills()->syncWithoutDetaching([$sid => ['proficiency' => ['beginner', 'intermediate', 'advanced'][rand(0, 2)]]]);
            }
            $profile->recalculateCompletion();

            Resume::firstOrCreate(['user_id' => $user->id, 'title' => 'My Resume'], [
                'is_primary' => true, 'is_draft' => false,
                'resume_template_id' => \App\Models\ResumeTemplate::first()?->id,
                'content' => json_encode(['summary' => $faker->paragraph()]),
            ]);

            $candidateUsers[] = $user;
        }

        // ── Applications ─────────────────────────────────────────────
        $jobs = Job::all();
        $statuses = ['applied', 'in_review', 'shortlisted', 'interview_scheduled', 'offered', 'rejected'];
        foreach ($candidateUsers as $ci => $candidate) {
            $resume = $candidate->resumes()->first();
            foreach ($jobs->random(rand(2, 4)) as $job) {
                $app = JobApplication::firstOrCreate(
                    ['job_id' => $job->id, 'candidate_id' => $candidate->id],
                    [
                        'resume_id' => $resume?->id,
                        'cover_letter' => $faker->paragraph(),
                        'status' => 'applied',
                        'applied_at' => now()->subDays(rand(0, 15)),
                    ]
                );
                if ($app->wasRecentlyCreated && rand(0, 1)) {
                    $status = $statuses[rand(0, 5)];
                    $app->changeStatus($status, $job->posted_by);
                    $job->increment('applications_count');
                }
            }
        }
    }
}
