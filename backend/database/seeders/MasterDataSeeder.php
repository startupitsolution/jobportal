<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\Designation;
use App\Models\Department;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\JobCategory;
use App\Models\JobSubcategory;
use App\Models\JobType;
use App\Models\Qualification;
use App\Models\Skill;
use App\Models\State;
use App\Models\WorkMode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // ── Job categories & subcategories ───────────────────────────
        $categories = [
            'IT & Software' => ['Software Development', 'Web Development', 'Mobile Development', 'DevOps', 'QA & Testing', 'Cybersecurity', 'Data Science', 'AI & Machine Learning'],
            'Design & Creative' => ['UI/UX Design', 'Graphic Design', 'Video Editing', 'Animation'],
            'Sales & Marketing' => ['Digital Marketing', 'SEO', 'Sales', 'Content Marketing', 'Social Media'],
            'Finance & Accounting' => ['Accounting', 'Financial Analysis', 'Banking', 'Insurance', 'Taxation'],
            'Healthcare' => ['Nursing', 'Pharmacy', 'Medical Officer', 'Lab Technician'],
            'Education & Training' => ['Teaching', 'Corporate Training', 'Academic Research'],
            'Engineering' => ['Mechanical', 'Civil', 'Electrical', 'Electronics', 'Chemical'],
            'Human Resources' => ['Recruitment', 'HR Operations', 'Payroll', 'Talent Acquisition'],
            'Customer Service' => ['BPO', 'Technical Support', 'Customer Success'],
            'Operations & Logistics' => ['Supply Chain', 'Warehouse', 'Procurement', 'Fleet Management'],
            'Hospitality & Tourism' => ['Hotel Management', 'Travel Desk', 'Food & Beverage'],
            'Legal' => ['Corporate Law', 'Litigation', 'Compliance'],
        ];

        foreach ($categories as $cat => $subs) {
            $category = JobCategory::firstOrCreate(
                ['slug' => Str::slug($cat)],
                ['name' => $cat, 'is_popular' => in_array($cat, ['IT & Software', 'Sales & Marketing', 'Design & Creative', 'Finance & Accounting', 'Human Resources', 'Customer Service'])]
            );
            foreach ($subs as $i => $sub) {
                JobSubcategory::firstOrCreate(
                    ['slug' => Str::slug($sub)],
                    ['job_category_id' => $category->id, 'name' => $sub, 'sort_order' => $i]
                );
            }
        }

        // ── Industries ───────────────────────────────────────────────
        $industries = [
            'Information Technology', 'Banking & Finance', 'Healthcare & Pharma',
            'Education & E-Learning', 'E-Commerce & Retail', 'Manufacturing',
            'Media & Entertainment', 'Telecommunications', 'Real Estate',
            'Hospitality & Travel', 'Automotive', 'Energy & Utilities',
            'Consulting', 'Logistics & Transportation', 'Government & Public Sector',
        ];
        foreach ($industries as $i => $ind) {
            Industry::firstOrCreate(['slug' => Str::slug($ind)], ['name' => $ind, 'sort_order' => $i]);
        }

        // ── Skills ───────────────────────────────────────────────────
        $skills = [
            'PHP', 'Laravel', 'JavaScript', 'TypeScript', 'React', 'Vue.js', 'Angular',
            'Node.js', 'Python', 'Django', 'Java', 'Spring Boot', 'C#', '.NET',
            'Flutter', 'Dart', 'React Native', 'Kotlin', 'Swift',
            'MySQL', 'PostgreSQL', 'MongoDB', 'Redis', 'Elasticsearch',
            'AWS', 'Azure', 'GCP', 'Docker', 'Kubernetes', 'CI/CD', 'Terraform',
            'Git', 'REST API', 'GraphQL', 'Microservices',
            'HTML', 'CSS', 'Tailwind CSS', 'Bootstrap', 'Sass',
            'Figma', 'Adobe XD', 'Photoshop', 'Illustrator',
            'SEO', 'Google Ads', 'Facebook Ads', 'Content Writing', 'Email Marketing',
            'Excel', 'Tally', 'SAP', 'QuickBooks', 'Financial Modeling',
            'Communication', 'Leadership', 'Project Management', 'Agile', 'Scrum',
            'Data Analysis', 'Machine Learning', 'Deep Learning', 'NLP',
            'Salesforce', 'CRM', 'Cold Calling', 'Negotiation',
        ];
        foreach ($skills as $skill) {
            Skill::firstOrCreate(['slug' => Str::slug($skill)], ['name' => $skill]);
        }

        // ── Job types / work modes / qualifications / experience ─────
        foreach (['Full Time', 'Part Time', 'Contract', 'Internship', 'Freelance', 'Temporary'] as $i => $t) {
            JobType::firstOrCreate(['slug' => Str::slug($t)], ['name' => $t, 'sort_order' => $i]);
        }

        foreach (['On-site', 'Remote', 'Hybrid'] as $i => $m) {
            WorkMode::firstOrCreate(['slug' => Str::slug($m)], ['name' => $m, 'sort_order' => $i]);
        }

        foreach (['High School', 'Diploma', 'Bachelor\'s Degree', 'Master\'s Degree', 'PhD', 'Any Graduate'] as $i => $q) {
            Qualification::firstOrCreate(['slug' => Str::slug($q)], ['name' => $q, 'sort_order' => $i]);
        }

        $levels = [
            ['Fresher', 0, 0], ['0-1 Years', 0, 1], ['1-3 Years', 1, 3],
            ['3-5 Years', 3, 5], ['5-8 Years', 5, 8], ['8-12 Years', 8, 12], ['12+ Years', 12, null],
        ];
        foreach ($levels as $i => [$name, $min, $max]) {
            ExperienceLevel::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'min_years' => $min, 'max_years' => $max, 'sort_order' => $i]
            );
        }

        // ── Departments & designations ───────────────────────────────
        $depts = [
            'Engineering' => ['Software Engineer', 'Senior Software Engineer', 'Tech Lead', 'Engineering Manager'],
            'Product' => ['Product Manager', 'Product Owner', 'Business Analyst'],
            'Design' => ['UI Designer', 'UX Designer', 'Graphic Designer'],
            'Marketing' => ['Marketing Manager', 'SEO Specialist', 'Content Writer'],
            'Sales' => ['Sales Executive', 'Account Manager', 'Business Development Manager'],
            'Finance' => ['Accountant', 'Financial Analyst', 'Finance Manager'],
            'Human Resources' => ['HR Executive', 'HR Manager', 'Recruiter'],
            'Operations' => ['Operations Manager', 'Logistics Coordinator'],
            'Customer Support' => ['Support Executive', 'Customer Success Manager'],
        ];
        foreach ($depts as $dept => $desigs) {
            $d = Department::firstOrCreate(['slug' => Str::slug($dept)], ['name' => $dept]);
            foreach ($desigs as $desig) {
                Designation::firstOrCreate(
                    ['slug' => Str::slug($desig)],
                    ['name' => $desig, 'department_id' => $d->id]
                );
            }
        }

        // ── Locations (India focused + international) ────────────────
        $india = Country::firstOrCreate(['code' => 'IN'], ['name' => 'India', 'phone_code' => '+91']);
        Country::firstOrCreate(['code' => 'US'], ['name' => 'United States', 'phone_code' => '+1']);
        Country::firstOrCreate(['code' => 'GB'], ['name' => 'United Kingdom', 'phone_code' => '+44']);
        Country::firstOrCreate(['code' => 'AE'], ['name' => 'United Arab Emirates', 'phone_code' => '+971']);
        Country::firstOrCreate(['code' => 'SG'], ['name' => 'Singapore', 'phone_code' => '+65']);
        Country::firstOrCreate(['code' => 'AU'], ['name' => 'Australia', 'phone_code' => '+61']);
        Country::firstOrCreate(['code' => 'CA'], ['name' => 'Canada', 'phone_code' => '+1']);
        Country::firstOrCreate(['code' => 'DE'], ['name' => 'Germany', 'phone_code' => '+49']);

        $statesCities = [
            'Maharashtra' => ['Mumbai', 'Pune', 'Nagpur', 'Nashik', 'Thane'],
            'Karnataka' => ['Bangalore', 'Mysore', 'Hubli', 'Mangalore'],
            'Tamil Nadu' => ['Chennai', 'Coimbatore', 'Madurai', 'Trichy'],
            'Telangana' => ['Hyderabad', 'Warangal', 'Secunderabad'],
            'Delhi' => ['New Delhi', 'Delhi NCR'],
            'Uttar Pradesh' => ['Noida', 'Lucknow', 'Kanpur', 'Varanasi', 'Agra'],
            'West Bengal' => ['Kolkata', 'Siliguri', 'Howrah'],
            'Gujarat' => ['Ahmedabad', 'Surat', 'Vadodara', 'Rajkot'],
            'Rajasthan' => ['Jaipur', 'Udaipur', 'Jodhpur', 'Kota'],
            'Kerala' => ['Kochi', 'Thiruvananthapuram', 'Kozhikode'],
            'Punjab' => ['Chandigarh', 'Ludhiana', 'Amritsar'],
            'Madhya Pradesh' => ['Indore', 'Bhopal', 'Gwalior'],
            'Haryana' => ['Gurgaon', 'Faridabad', 'Panipat'],
            'Odisha' => ['Bhubaneswar', 'Cuttack'],
            'Bihar' => ['Patna', 'Gaya'],
        ];

        $popularCities = ['Mumbai', 'Bangalore', 'Chennai', 'Hyderabad', 'New Delhi', 'Pune', 'Kolkata', 'Gurgaon', 'Noida', 'Ahmedabad', 'Kochi', 'Jaipur'];

        foreach ($statesCities as $stateName => $cities) {
            $state = State::firstOrCreate(
                ['country_id' => $india->id, 'name' => $stateName],
                ['code' => Str::upper(Str::substr(Str::slug($stateName), 0, 3))]
            );
            foreach ($cities as $cityName) {
                City::firstOrCreate(
                    ['state_id' => $state->id, 'name' => $cityName],
                    ['is_popular' => in_array($cityName, $popularCities)]
                );
            }
        }
    }
}
