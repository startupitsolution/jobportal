<?php

namespace Database\Seeders;

use App\Models\AppNavigationItem;
use App\Models\AppOnboardingScreen;
use App\Models\FeatureFlag;
use App\Models\HomepageSection;
use App\Models\NotificationTemplate;
use App\Models\Page;
use App\Models\PlanFeature;
use App\Models\ResumeTemplate;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\SupportCategory;
use App\Models\Faq;
use Illuminate\Database\Seeder;

class PlatformConfigSeeder extends Seeder
{
    public function run(): void
    {
        // ── Feature flags ────────────────────────────────────────────
        $flags = [
            'job_search' => 'Job Search',
            'employer_registration' => 'Employer Registration',
            'candidate_registration' => 'Candidate Registration',
            'resume_builder' => 'Resume Builder',
            'ai_resume_builder' => 'AI Resume Builder',
            'premium_subscriptions' => 'Premium Subscriptions',
            'messaging' => 'Messaging',
            'interviews' => 'Interviews',
            'company_reviews' => 'Company Reviews',
            'candidate_search' => 'Candidate Search',
            'job_alerts' => 'Job Alerts',
            'career_resources' => 'Career Resources',
            'featured_jobs' => 'Featured Jobs',
            'payment_gateway' => 'Payment Gateway',
            'social_login' => 'Social Login',
        ];
        foreach ($flags as $key => $name) {
            FeatureFlag::firstOrCreate(['key' => $key], [
                'name' => $name,
                'is_enabled' => !in_array($key, ['ai_resume_builder', 'social_login']),
            ]);
        }

        // ── Settings ─────────────────────────────────────────────────
        $settings = [
            ['site_name', 'JobPortal', 'string', 'branding', true],
            ['site_tagline', 'Find Your Dream Job', 'string', 'branding', true],
            ['site_logo', '', 'string', 'branding', true],
            ['site_favicon', '', 'string', 'branding', false],
            ['primary_color', '#7138E8', 'string', 'theme', true],
            ['secondary_color', '#3155EF', 'string', 'theme', true],
            ['accent_color', '#13B8A6', 'string', 'theme', true],
            ['contact_email', 'support@jobportal.local', 'string', 'contact', true],
            ['contact_phone', '+91 98765 43210', 'string', 'contact', true],
            ['contact_address', 'JobPortal HQ, Bangalore, India', 'string', 'contact', true],
            ['facebook_url', '', 'string', 'social', true],
            ['twitter_url', '', 'string', 'social', true],
            ['linkedin_url', '', 'string', 'social', true],
            ['instagram_url', '', 'string', 'social', true],
            ['youtube_url', '', 'string', 'social', true],
            ['default_currency', 'INR', 'string', 'general', true],
            ['currency_symbol', '₹', 'string', 'general', true],
            ['jobs_per_page', '15', 'integer', 'general', false],
            ['auto_approve_jobs', '0', 'boolean', 'jobs', false],
            ['auto_approve_companies', '0', 'boolean', 'jobs', false],
            ['allow_employer_registration', '1', 'boolean', 'auth', false],
            ['allow_candidate_registration', '1', 'boolean', 'auth', false],
            ['require_email_verification', '0', 'boolean', 'auth', false],
            ['tax_percentage', '18', 'decimal', 'payments', false],
            ['payment_test_mode', '1', 'boolean', 'payments', false],
            ['max_resume_upload_mb', '5', 'integer', 'uploads', false],
            ['max_logo_upload_mb', '2', 'integer', 'uploads', false],
            ['maintenance_message', 'We are performing scheduled maintenance. Please check back soon.', 'string', 'system', false],
            ['app_maintenance_mode', '0', 'boolean', 'app', true],
            ['app_store_url', '', 'string', 'app', true],
            ['play_store_url', '', 'string', 'app', true],
        ];
        foreach ($settings as [$key, $value, $type, $group, $public]) {
            Setting::firstOrCreate(['key' => $key], [
                'value' => $value, 'type' => $type, 'group' => $group, 'is_public' => $public,
            ]);
        }

        // ── Subscription plans ───────────────────────────────────────
        $candidateFree = SubscriptionPlan::firstOrCreate(['slug' => 'candidate-free'], [
            'name' => 'Free', 'target' => 'candidate', 'price' => 0,
            'duration_unit' => 'month', 'duration_value' => 1, 'sort_order' => 0,
            'description' => 'Get started with job search essentials',
        ]);
        $this->features($candidateFree, [
            'job_apply' => ['Job Applications', null, null],
            'resume_templates_free' => ['Free Resume Templates', '3', 3],
            'resume_downloads' => ['Resume Downloads', '5 per month', 5],
            'job_alerts' => ['Job Alerts', 'basic', 3],
            'profile_analytics' => ['Profile Analytics', '0', 0],
        ]);

        $candidatePremium = SubscriptionPlan::firstOrCreate(['slug' => 'candidate-premium'], [
            'name' => 'Premium', 'target' => 'candidate', 'price' => 499,
            'duration_unit' => 'month', 'duration_value' => 1, 'sort_order' => 1,
            'is_featured' => true,
            'description' => 'Boost your job search with premium features',
        ]);
        $this->features($candidatePremium, [
            'job_apply' => ['Job Applications', null, null],
            'resume_templates_premium' => ['All Resume Templates', 'all', null],
            'resume_downloads' => ['Resume Downloads', 'unlimited', null],
            'job_alerts' => ['Advanced Job Alerts', 'advanced', null],
            'profile_analytics' => ['Profile Analytics', '1', 1],
            'priority_support' => ['Priority Support', '1', 1],
            'ai_resume_assist' => ['AI Resume Assistance', '1', 1],
        ]);

        $candidatePro = SubscriptionPlan::firstOrCreate(['slug' => 'candidate-professional'], [
            'name' => 'Professional', 'target' => 'candidate', 'price' => 999,
            'duration_unit' => 'month', 'duration_value' => 3, 'sort_order' => 2,
            'description' => 'Career acceleration package',
        ]);
        $this->features($candidatePro, [
            'job_apply' => ['Job Applications', null, null],
            'resume_templates_premium' => ['All Resume Templates', 'all', null],
            'resume_downloads' => ['Resume Downloads', 'unlimited', null],
            'job_alerts' => ['Advanced Job Alerts', 'advanced', null],
            'profile_analytics' => ['Advanced Profile Analytics', '1', 1],
            'priority_support' => ['Priority Support', '1', 1],
            'ai_resume_assist' => ['AI Resume Assistance', '1', 1],
            'career_coaching' => ['Career Resources', '1', 1],
            'featured_profile' => ['Featured Profile Badge', '1', 1],
        ]);

        $employerBasic = SubscriptionPlan::firstOrCreate(['slug' => 'employer-basic'], [
            'name' => 'Basic', 'target' => 'employer', 'price' => 0,
            'duration_unit' => 'month', 'duration_value' => 1, 'sort_order' => 0,
            'description' => 'Try recruiting for free',
        ]);
        $this->features($employerBasic, [
            'job_posts' => ['Job Postings', '2 per month', 2],
            'active_jobs' => ['Active Jobs', '2', 2],
            'featured_jobs' => ['Featured Jobs', '0', 0],
            'candidate_profiles' => ['Candidate Profile Access', 'limited', 10],
            'resume_downloads' => ['Resume Downloads', '5 per month', 5],
            'team_members' => ['Team Members', '1', 1],
            'analytics' => ['Basic Analytics', '1', 1],
        ]);

        $employerStarter = SubscriptionPlan::firstOrCreate(['slug' => 'employer-starter'], [
            'name' => 'Starter', 'target' => 'employer', 'price' => 1999,
            'duration_unit' => 'month', 'duration_value' => 1, 'sort_order' => 1,
            'description' => 'For growing teams',
        ]);
        $this->features($employerStarter, [
            'job_posts' => ['Job Postings', '10 per month', 10],
            'active_jobs' => ['Active Jobs', '10', 10],
            'featured_jobs' => ['Featured Jobs', '2', 2],
            'candidate_profiles' => ['Candidate Profile Access', '100 per month', 100],
            'resume_downloads' => ['Resume Downloads', '50 per month', 50],
            'team_members' => ['Team Members', '3', 3],
            'analytics' => ['Standard Analytics', '1', 1],
            'talent_pool' => ['Talent Pool', '1', 1],
        ]);

        $employerPro = SubscriptionPlan::firstOrCreate(['slug' => 'employer-professional'], [
            'name' => 'Professional', 'target' => 'employer', 'price' => 4999,
            'duration_unit' => 'month', 'duration_value' => 1, 'sort_order' => 2,
            'is_featured' => true,
            'description' => 'Full recruitment toolkit',
        ]);
        $this->features($employerPro, [
            'job_posts' => ['Job Postings', '50 per month', 50],
            'active_jobs' => ['Active Jobs', '50', 50],
            'featured_jobs' => ['Featured Jobs', '10', 10],
            'candidate_profiles' => ['Candidate Profile Access', '500 per month', 500],
            'resume_downloads' => ['Resume Downloads', '200 per month', 200],
            'team_members' => ['Team Members', '10', 10],
            'analytics' => ['Advanced Analytics', '1', 1],
            'talent_pool' => ['Talent Pool', '1', 1],
            'priority_support' => ['Priority Support', '1', 1],
            'hiring_branding' => ['Employer Branding', '1', 1],
        ]);

        $employerEnterprise = SubscriptionPlan::firstOrCreate(['slug' => 'employer-enterprise'], [
            'name' => 'Enterprise', 'target' => 'employer', 'price' => 14999,
            'duration_unit' => 'month', 'duration_value' => 1, 'sort_order' => 3,
            'description' => 'Unlimited scale for large organizations',
        ]);
        $this->features($employerEnterprise, [
            'job_posts' => ['Job Postings', 'unlimited', null],
            'active_jobs' => ['Active Jobs', 'unlimited', null],
            'featured_jobs' => ['Featured Jobs', 'unlimited', null],
            'candidate_profiles' => ['Candidate Profile Access', 'unlimited', null],
            'resume_downloads' => ['Resume Downloads', 'unlimited', null],
            'team_members' => ['Team Members', 'unlimited', null],
            'analytics' => ['Enterprise Analytics', '1', 1],
            'talent_pool' => ['Talent Pool', '1', 1],
            'priority_support' => ['Dedicated Support', '1', 1],
            'hiring_branding' => ['Employer Branding', '1', 1],
            'api_access' => ['API Access', '1', 1],
        ]);

        // ── Resume templates ─────────────────────────────────────────
        $templates = [
            ['Modern', 'modern', false, true],
            ['Professional', 'professional', false, true],
            ['Minimal', 'minimal', false, true],
            ['Creative', 'creative', true, false],
            ['Executive', 'executive', true, true],
            ['Fresher', 'fresher', false, true],
            ['Technical', 'technical', true, true],
            ['ATS Friendly', 'ats-friendly', false, true],
            ['Corporate', 'corporate', true, true],
            ['Designer', 'designer', true, false],
        ];
        foreach ($templates as $i => [$name, $slug, $premium, $ats]) {
            ResumeTemplate::firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'is_premium' => $premium,
                'is_ats_friendly' => $ats,
                'category' => 'general',
                'sort_order' => $i,
                'description' => "$name resume template",
            ]);
        }

        // ── Homepage sections ────────────────────────────────────────
        $sections = [
            ['hero', 'Hero Section', 'both', 0],
            ['stats', 'Platform Statistics', 'both', 1],
            ['popular_categories', 'Popular Job Categories', 'both', 2],
            ['featured_jobs', 'Featured Jobs', 'both', 3],
            ['latest_jobs', 'Latest Jobs', 'both', 4],
            ['recommended_jobs', 'Recommended Jobs', 'both', 5],
            ['top_companies', 'Top Hiring Companies', 'both', 6],
            ['jobs_by_city', 'Jobs by City', 'both', 7],
            ['remote_jobs', 'Remote Opportunities', 'both', 8],
            ['fresher_jobs', 'Fresher Opportunities', 'web', 9],
            ['high_salary_jobs', 'High Salary Jobs', 'web', 10],
            ['browse_industries', 'Browse by Industry', 'web', 11],
            ['resume_builder_promo', 'Resume Builder Promotion', 'both', 12],
            ['how_it_works', 'How It Works', 'web', 13],
            ['employer_cta', 'Employer Registration CTA', 'web', 14],
            ['success_stories', 'Success Stories', 'web', 15],
            ['testimonials', 'Testimonials', 'both', 16],
            ['career_blogs', 'Career Blogs', 'both', 17],
            ['faqs', 'FAQs', 'web', 18],
            ['newsletter', 'Newsletter', 'both', 19],
            ['app_download', 'Download App', 'web', 20],
        ];
        foreach ($sections as [$key, $title, $platform, $order]) {
            HomepageSection::firstOrCreate(['key' => $key], [
                'title' => $title, 'platform' => $platform,
                'is_enabled' => true, 'sort_order' => $order,
                'config' => json_encode(['limit' => 8]),
            ]);
        }

        // ── App navigation ───────────────────────────────────────────
        $navCandidate = [
            ['home', 'Home', 'home', '/candidate/home', 0],
            ['search', 'Search', 'search', '/jobs/search', 1],
            ['applications', 'Applications', 'briefcase', '/candidate/applications', 2],
            ['messages', 'Messages', 'message-circle', '/messages', 3],
            ['profile', 'Profile', 'user', '/candidate/profile', 4],
        ];
        $navEmployer = [
            ['dashboard', 'Dashboard', 'layout-dashboard', '/employer/dashboard', 0],
            ['jobs', 'Jobs', 'briefcase', '/employer/jobs', 1],
            ['applicants', 'Applicants', 'users', '/employer/applicants', 2],
            ['messages', 'Messages', 'message-circle', '/messages', 3],
            ['profile', 'Profile', 'building', '/employer/company', 4],
        ];
        foreach ($navCandidate as [$key, $label, $icon, $route, $order]) {
            AppNavigationItem::firstOrCreate(['role' => 'candidate', 'key' => $key], [
                'label' => $label, 'icon' => $icon, 'route' => $route, 'sort_order' => $order,
            ]);
        }
        foreach ($navEmployer as [$key, $label, $icon, $route, $order]) {
            AppNavigationItem::firstOrCreate(['role' => 'employer', 'key' => $key], [
                'label' => $label, 'icon' => $icon, 'route' => $route, 'sort_order' => $order,
            ]);
        }

        // ── Onboarding screens ───────────────────────────────────────
        $onboarding = [
            ['Find Your Dream Job', 'Search thousands of jobs from top companies and apply in one tap.', 0,
                'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1200&q=80'],
            ['Build a Stunning Resume', 'Create professional resumes with our free resume builder.', 1,
                'https://images.unsplash.com/photo-1586281380349-632531db7ed4?auto=format&fit=crop&w=1200&q=80'],
            ['Get Hired Faster', 'Track applications, attend interviews and get job offers.', 2,
                'https://images.unsplash.com/photo-1521791136064-7986c2920216?auto=format&fit=crop&w=1200&q=80'],
        ];
        foreach ($onboarding as [$title, $desc, $order, $image]) {
            AppOnboardingScreen::firstOrCreate(['title' => $title], [
                'description' => $desc, 'sort_order' => $order, 'image' => $image,
            ]);
        }

        // ── Notification templates ───────────────────────────────────
        $templates = [
            ['welcome', 'Welcome Email', 'email', 'Welcome to {site_name}!', 'Hi {name}, welcome aboard! Start exploring jobs today.'],
            ['application_received', 'Application Received', 'email', 'New application for {job_title}', '{candidate_name} applied for {job_title} at {company_name}.'],
            ['application_status', 'Application Status Update', 'email', 'Your application status changed', 'Your application for {job_title} is now: {status}.'],
            ['interview_scheduled', 'Interview Scheduled', 'email', 'Interview scheduled: {job_title}', 'Interview on {date} at {time}. {instructions}'],
            ['job_offer', 'Job Offer', 'email', 'You received a job offer!', '{company_name} has sent you an offer for {designation}.'],
            ['new_message', 'New Message', 'push', 'New message from {sender_name}', '{preview}'],
            ['job_approved', 'Job Approved', 'email', 'Your job posting is live', '{job_title} is now live on {site_name}.'],
            ['company_verified', 'Company Verified', 'email', 'Company verification approved', '{company_name} has been verified.'],
            ['payment_success', 'Payment Success', 'email', 'Payment received', 'Your payment of {amount} was successful. Invoice: {invoice_number}'],
            ['subscription_expiry', 'Subscription Expiring', 'email', 'Your subscription expires soon', 'Your {plan_name} plan expires on {end_date}.'],
            ['support_reply', 'Support Ticket Reply', 'email', 'Re: {ticket_subject}', 'You have a new reply on ticket {ticket_number}.'],
            ['job_alert', 'Job Alert', 'email', '{count} new jobs matching your criteria', 'New jobs matching your alert "{alert_name}".'],
        ];
        foreach ($templates as [$key, $name, $channel, $subject, $body]) {
            NotificationTemplate::firstOrCreate(['key' => $key], [
                'name' => $name, 'channel' => $channel,
                'subject' => $subject, 'body' => $body,
                'variables' => json_encode(['name', 'job_title', 'company_name', 'status']),
            ]);
        }

        // ── Support categories ───────────────────────────────────────
        foreach (['Account & Login', 'Payments & Billing', 'Job Applications', 'Technical Issue', 'Report a Problem', 'Other'] as $cat) {
            SupportCategory::firstOrCreate(['slug' => \Illuminate\Support\Str::slug($cat)], ['name' => $cat]);
        }

        // ── FAQs ─────────────────────────────────────────────────────
        $faqs = [
            ['How do I create an account?', 'Click Sign Up, choose your role (Job Seeker or Employer), fill in your details and verify your email.', 'getting_started'],
            ['How do I apply for a job?', 'Browse jobs, open a job listing and click Apply Now. Select your resume and answer any screening questions.', 'candidates'],
            ['Is JobPortal free for job seekers?', 'Yes! Job seekers can search and apply for jobs for free. Premium plans unlock advanced resume features and analytics.', 'pricing'],
            ['How do I post a job as an employer?', 'Register an employer account, complete company verification, then use "Post a Job" from your dashboard.', 'employers'],
            ['How does the resume builder work?', 'Choose a template, fill in your details, preview and download as PDF. Premium templates require a subscription.', 'resume'],
            ['How do I contact support?', 'Use the Help Center, create a support ticket, or email us at support@jobportal.local.', 'support'],
        ];
        foreach ($faqs as $i => [$q, $a, $cat]) {
            Faq::firstOrCreate(['question' => $q], ['answer' => $a, 'category' => $cat, 'sort_order' => $i]);
        }

        // ── CMS pages ────────────────────────────────────────────────
        $pages = [
            ['About Us', 'about-us', 'Learn about JobPortal — the modern recruitment platform connecting talent with opportunity.'],
            ['Privacy Policy', 'privacy-policy', 'Your privacy matters. This page describes how we collect, use and protect your data.'],
            ['Terms & Conditions', 'terms-and-conditions', 'Terms governing use of the JobPortal platform.'],
            ['Refund Policy', 'refund-policy', 'Our refund policy for subscription purchases.'],
            ['Help Center', 'help-center', 'Find answers and get support.'],
        ];
        foreach ($pages as [$title, $slug, $content]) {
            Page::firstOrCreate(['slug' => $slug], [
                'title' => $title, 'content' => "<p>$content</p>", 'show_in_footer' => true,
            ]);
        }
    }

    private function features(SubscriptionPlan $plan, array $features): void
    {
        foreach ($features as $key => [$label, $value, $limit]) {
            PlanFeature::firstOrCreate(
                ['subscription_plan_id' => $plan->id, 'feature_key' => $key],
                ['label' => $label, 'value' => $value, 'limit_value' => $limit]
            );
        }
    }
}
