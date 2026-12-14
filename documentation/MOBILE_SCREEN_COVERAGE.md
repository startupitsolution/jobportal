# JobFinder Mobile Screen Coverage Matrix

Legend:
- **UI**: Flutter screen implemented (`DONE`), partially implemented (`PARTIAL`), or missing (`MISSING`).
- **API**: backend endpoint exists and is usable by the app (`DONE`), partial/needs work (`PARTIAL`), or missing (`MISSING`).
- **Admin**: manageable from Laravel admin/web or the new mobile admin API (`DONE`) or web-only/partial/missing.
- **Test**: `analyze+unit` = `flutter analyze` clean and widget/unit tests pass; `smoke` = API smoke-tested; `not run` = not device-tested yet.
- **Status**: overall completion for that inventory item.

Updated after the enterprise mobile expansion pass. Backend gaps listed at the bottom are the remaining work.

## Part 1 — Splash, Onboarding and Authentication

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 01 | Splash Screen | All | `features/auth/splash_screen.dart` + RootGate | DONE | DONE (`app-config`) | DONE | analyze+unit | DONE |
| 02 | Welcome Screen | Guest | `main.dart` `WelcomeScreen` role cards | DONE | DONE | DONE | analyze+unit | DONE |
| 03 | Onboarding – Discover Jobs | Guest | `features/auth/onboarding_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 04 | Onboarding – Build Resume | Guest | `features/auth/onboarding_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 05 | Onboarding – Connect Employers | Guest | `features/auth/onboarding_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 06 | Select Account Type | Guest | `register_screen.dart` `initialRole` | DONE | DONE | N/A | analyze+unit | DONE |
| 07 | Login Screen | All | `features/auth/login_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 08 | Candidate Registration | Candidate | `register_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 09 | Employer Registration | Employer | `register_screen.dart` + company name | DONE | DONE | DONE | analyze+unit | DONE |
| 10 | Email/Mobile Verification | All | — | MISSING | MISSING (verify-otp stub 501) | PARTIAL | not run | MISSING |
| 11 | OTP Verification | All | — | MISSING | MISSING | PARTIAL | not run | MISSING |
| 12 | Forgot Password | All | `features/auth/forgot_password_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 13 | Reset Password | All | `features/auth/reset_password_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 14 | Password Reset Success | All | reset flow success state | DONE | DONE | N/A | analyze+unit | DONE |
| 15 | Terms Acceptance | All | register terms checkbox + validation | DONE | PARTIAL | DONE (pages) | analyze+unit | DONE |
| 16 | Account Setup Completion | All | — | MISSING | PARTIAL | N/A | not run | MISSING |

## Part 2 — Candidate Home and Job Discovery

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 17 | Candidate Home Dashboard | Candidate | `candidate/dashboard_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 18 | Job Search | Candidate/Public | `public/jobs_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 19 | Search Suggestions | Public | `jobs_screen.dart` debounced suggestions | DONE | DONE (`jobs/suggest`, `skills`) | N/A | analyze+unit | DONE |
| 20 | Recent Searches | Public | `jobs_screen.dart` SharedPreferences recents | DONE | DONE | N/A | analyze+unit | DONE |
| 21 | Advanced Job Filters | Public/Candidate | `jobs_screen.dart` filter sheet | DONE | DONE | DONE | analyze+unit | DONE |
| 22 | Location Selection | Public | cascading country/state/city + cities | DONE | DONE | DONE | analyze+unit | DONE |
| 23 | Job Category Listing | Public | `home_screen.dart` category chips | DONE | DONE | DONE | analyze+unit | DONE |
| 24 | Jobs by Category | Public | `JobsScreen(category:)` deep params | DONE | DONE | DONE | analyze+unit | DONE |
| 25 | Recommended Jobs | Candidate | home/dashboard recommended rail | DONE | DONE | N/A | analyze+unit | DONE |
| 26 | Latest Jobs | Public | home + jobs list | DONE | DONE | DONE | analyze+unit | DONE |
| 27 | Remote Jobs | Public | `JobsScreen(remoteOnly:)` | DONE | DONE | DONE | analyze+unit | DONE |
| 28 | Fresher Jobs | Public | `JobsScreen(fresherOnly:)` | DONE | DONE | DONE | analyze+unit | DONE |
| 29 | Featured Jobs | Public | home featured section | DONE | DONE | DONE | analyze+unit | DONE |
| 30 | Job Details | Public/Candidate | `public/job_detail_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 31 | Similar Jobs | Public | company-based similar rail | DONE | DONE (`jobs?company_id`) | N/A | analyze+unit | DONE |
| 32 | Saved Jobs | Candidate | `candidate/saved_jobs_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 33 | Job Alerts | Candidate | `candidate/job_alerts_screen.dart` | DONE | DONE | PARTIAL | analyze+unit | DONE |
| 34 | Create/Edit Job Alerts | Candidate | job alerts create/list/delete | PARTIAL | DONE | PARTIAL | analyze+unit | PARTIAL |

## Part 3 — Company Discovery

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 35 | Company Listing | Public | `public/companies_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 36 | Company Search | Public | companies search + verified filter | DONE | DONE | DONE | analyze+unit | DONE |
| 37 | Company Profile | Public/Candidate | `public/company_detail_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 38 | Company Overview | Public | description/culture/benefits/social | DONE | DONE | DONE | analyze+unit | DONE |
| 39 | Company Open Jobs | Public | company detail jobs | DONE | DONE | DONE | analyze+unit | DONE |
| 40 | Company Reviews | Public | reviews list + rating | DONE | DONE | DONE | analyze+unit | DONE |
| 41 | Write Company Review | Auth | `_ReviewDialog` | DONE | DONE | DONE | analyze+unit | DONE |
| 42 | Company Gallery | Public | horizontal gallery | DONE | DONE | DONE | analyze+unit | DONE |
| 43 | Company Culture | Public | culture + benefits sections | DONE | DONE | DONE | analyze+unit | DONE |
| 44 | Followed Companies | Candidate | `candidate/followed_companies_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |

## Part 4 — Candidate Profile and Documents

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 45 | Candidate Profile | Candidate | `candidate/profile_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 46 | Edit Basic Information | Candidate | `candidate/edit_profile_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 47 | Edit About Me | Candidate | headline/about/carer objective fields | DONE | DONE | N/A | analyze+unit | DONE |
| 48 | Manage Skills | Candidate | skill chips + proficiency picker | DONE | DONE | DONE | analyze+unit | DONE |
| 49 | Add Work Experience | Candidate | `profile_sections_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 50 | Edit Work Experience | Candidate | `profile_sections_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 51 | Education Management | Candidate | `profile_sections_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 52 | Certifications Management | Candidate | `profile_sections_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 53 | Projects/Portfolio | Candidate | `profile_sections_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 54 | Languages | Candidate | `profile_sections_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 55 | Career Preferences | Candidate | `profile_sections_screen.dart` prefs sheet | DONE | DONE | N/A | analyze+unit | DONE |
| 56 | Salary Expectations | Candidate | profile fields + preferences | DONE | DONE | N/A | analyze+unit | DONE |
| 57 | Resume and Documents | Candidate | `resumes_screen.dart` + builder home | DONE | DONE | DONE | analyze+unit | DONE |
| 58 | Upload Resume/Document | Candidate | `resumes/documents` endpoint exists; picker UI pending | PARTIAL | DONE | DONE | not run | PARTIAL |
| 59 | Document Preview | Candidate | resume PDF preview/download/share | DONE | DONE (`resumes/{id}/download`) | DONE | analyze+unit | DONE |
| 60 | Profile Visibility | Candidate | `profile_sections_screen.dart` privacy | DONE | DONE | N/A | analyze+unit | DONE |

## Part 5 — Professional Resume Builder

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 61 | Resume Builder Dashboard | Candidate | `resume_builder_home_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 62 | Resume Template Listing | Candidate | `resume_templates_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 63 | Resume Template Preview | Candidate | template preview sheet | DONE | DONE | DONE | analyze+unit | DONE |
| 64 | Select Resume Template | Candidate | create-from-template flow | DONE | DONE | DONE | analyze+unit | DONE |
| 65 | Personal Details | Candidate | `resume_editor_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 66 | Professional Summary | Candidate | `resume_editor_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 67 | Work Experience Section | Candidate | `resume_editor_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 68 | Education Details | Candidate | `resume_editor_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 69 | Skills/Certifications | Candidate | `resume_editor_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 70 | Projects/Achievements | Candidate | `resume_editor_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 71 | Resume Customization | Candidate | theme primary/accent pickers | DONE | DONE (`theme` in PUT/POST) | DONE | analyze+unit | DONE |
| 72 | Resume Preview | Candidate | `resume_preview_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 73 | Resume Download/Share | Candidate | `ResumeDownloader` PDF/share | DONE | DONE (`resumes/{id}/download`) | DONE | analyze+unit | DONE |
| 74 | My Created Resumes | Candidate | builder home + resumes screen | DONE | DONE | DONE | analyze+unit | DONE |

## Part 6 — Job Application and Tracking

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 75 | Apply for Job | Candidate | `job_detail_screen.dart` apply sheet | DONE | DONE | DONE | analyze+unit | DONE |
| 76 | Select Resume | Candidate | `_ApplySheet` resume picker | DONE | DONE | DONE | analyze+unit | DONE |
| 77 | Screening Questions | Candidate | `_ApplySheet` typed answers | DONE | DONE | DONE | analyze+unit | DONE |
| 78 | Cover Letter | Candidate | apply sheet cover letter | DONE | DONE | DONE | analyze+unit | DONE |
| 79 | Application Review | Candidate | apply sheet summary/confirm | DONE | DONE | DONE | analyze+unit | DONE |
| 80 | Application Submitted | Candidate | success state/snackbar | DONE | DONE | DONE | analyze+unit | DONE |
| 81 | My Applications | Candidate | `candidate/applications_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 82 | Application Details/Timeline | Candidate | application detail | DONE | DONE | DONE | analyze+unit | DONE |
| 83 | Interview Schedule | Candidate | interviews + application detail | DONE | DONE | DONE | analyze+unit | DONE |
| 84 | Interview Details | Candidate | interview detail sections | DONE | DONE | DONE | analyze+unit | DONE |
| 85 | Offer Letter | Candidate | `candidate/offers_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 86 | Withdraw Application | Candidate | application detail withdraw | DONE | DONE | DONE | analyze+unit | DONE |

## Part 7 — Messaging and Notifications

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 87 | Conversations Listing | Auth | `shared/conversations_screen.dart` | DONE | DONE | PARTIAL | analyze+unit | DONE |
| 88 | Individual Chat | Auth | `shared/conversation_screen.dart` | DONE | DONE | PARTIAL | analyze+unit | DONE |
| 89 | Attachment Preview | Auth | file picker/send + chips; download endpoint added | PARTIAL | DONE (`messages/{id}/attachments/{id}`) | PARTIAL | analyze+unit | PARTIAL |
| 90 | Recruiter Profile | Auth | — | MISSING | PARTIAL | N/A | not run | MISSING |
| 91 | Notifications | Auth | `shared/notifications_screen.dart` + deep links | DONE | DONE | DONE | analyze+unit | DONE |
| 92 | Notification Preferences | Auth | `notification_preferences_screen.dart` | DONE | DONE | PARTIAL | analyze+unit | DONE |

## Part 8 — Employer Registration and Dashboard

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 93 | Employer Dashboard | Employer | `employer/dashboard_screen.dart` | DONE | DONE | N/A | analyze+unit | DONE |
| 94 | Employer Company Setup | Employer | `employer/company_profile_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 95 | Company Verification | Employer | `company/verification` endpoint; UI pending | PARTIAL | DONE | DONE | not run | PARTIAL |
| 96 | Edit Company Profile | Employer | `company_profile_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 97 | Logo/Banner Management | Employer | logo endpoint; banner upload UI pending | PARTIAL | DONE (`company/logo`) | DONE | not run | PARTIAL |
| 98 | Employer Profile | Employer | — | MISSING | PARTIAL | DONE | not run | MISSING |
| 99 | Team Management | Employer | `employer/team_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |

## Part 9 — Employer Job Management

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 100 | Manage Jobs | Employer | `employer/jobs_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 101 | Post Job – Basic Details | Employer | `employer/job_form_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 102 | Post Job – Requirements | Employer | job form fields/skills | DONE | DONE | DONE | analyze+unit | DONE |
| 103 | Post Job – Screening Questions | Employer | `job_form_screen.dart` builder | DONE | DONE | DONE | analyze+unit | DONE |
| 104 | Post Job – Preview/Publish | Employer | submit + status flow | PARTIAL | DONE | DONE | analyze+unit | PARTIAL |
| 105 | Edit Job | Employer | `job_form_screen.dart` edit mode | DONE | DONE | DONE | analyze+unit | DONE |
| 106 | Job Drafts | Employer | status filter/pending-draft handling | DONE | DONE | DONE | analyze+unit | DONE |
| 107 | Expired/Closed Jobs | Employer | status actions + duplicate | DONE | DONE | DONE | analyze+unit | DONE |

## Part 10 — Applicant Management and Recruitment

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 108 | All Applicants | Employer | `employer/applicants_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 109 | Applicant Details/Resume | Employer | `employer/applicant_detail_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 110 | Shortlisted Applicants | Employer | filters + bulk status | DONE | DONE | DONE | analyze+unit | DONE |
| 111 | Schedule Interview | Employer | applicant detail + interviews | DONE | DONE | DONE | analyze+unit | DONE |
| 112 | Interview Management | Employer | `employer/interviews_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 113 | Create/Send Offer | Employer | `employer/offers_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 114 | Hiring History/Rejected | Employer | status filters/history | DONE | DONE | DONE | analyze+unit | DONE |
| 115 | Talent Pools | Employer | `candidates_screen.dart` pools UI | DONE | DONE | DONE | analyze+unit | DONE |
| 116 | Bulk Applicant Actions | Employer | applicants multi-select bar | DONE | DONE | DONE | analyze+unit | DONE |

## Part 11 — Analytics, Subscription and Payments

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 117 | Analytics and Reports | Employer | `employer/analytics_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 118 | Job Performance Analytics | Employer | analytics top jobs/funnel | DONE | DONE | DONE | analyze+unit | DONE |
| 119 | Subscription Plans | Both | candidate/employer subscription screens | DONE | DONE | DONE | analyze+unit | DONE |
| 120 | Checkout and Payment | Both | `subscription_checkout.dart` test/live flow | DONE | DONE | DONE | analyze+unit | DONE |
| 121 | Subscription Management | Both | plans + cancel + payments tabs | DONE | DONE | DONE | analyze+unit | DONE |
| 122 | Payment History/Invoices | Both | payments screens + invoice detail | DONE | DONE | DONE | analyze+unit | DONE |
| 123 | Refund Requests | Both | invoice/payment refund action | DONE | DONE | DONE | analyze+unit | DONE |

## Part 12 — Settings, Support and Legal

| ID | Screen | Role | Flutter route/file | UI | API | Admin | Test | Status |
|---:|---|---|---|---|---|---|---|---|
| 124 | Settings Dashboard | Both | candidate settings + employer more | DONE | DONE | DONE | analyze+unit | DONE |
| 125 | Account and Security Settings | Both | `account_security_screen.dart` | DONE | DONE | DONE | analyze+unit | DONE |
| 126 | Help Center and FAQs | Public/Auth | `faqs_screen.dart`, support center | DONE | DONE | DONE | analyze+unit | DONE |
| 127 | Contact Support/Tickets | Auth | `features/support/*` | DONE | DONE | DONE | analyze+unit | DONE |
| 128 | Privacy/Legal Pages | Public/Auth | `content_page_screen.dart` + legal menu | DONE | DONE | DONE | analyze+unit | DONE |
| 129 | Account Deletion/Logout | Auth | delete account + logout | DONE | DONE | DONE | analyze+unit | DONE |
| 130 | Admin Mobile Dashboard | Admin | `features/admin/*` | DONE | DONE | DONE | analyze+unit | DONE |

## Supporting states / cross-cutting

| Area | Status | Notes |
|---|---|---|
| Loading/skeleton/error/empty | DONE | `LoadingView`, `ErrorView`, `EmptyState`, skeleton job card |
| No internet/server error | DONE | `ApiClient` returns detailed `ApiException`; screens show retryable error states |
| Session expired/401 handling | PARTIAL | token kept in secure storage; no global 401 logout/re-login flow yet |
| Maintenance/force update | PARTIAL | `app-config` returns flags; app does not enforce yet |
| Deep links | PARTIAL | `app_links` handles public job/company/blog links (`jobportal://` + path-based); auth deep links route through notification action_url handling only |
| Notification routing | DONE | `notifications_screen.dart` maps known `action_url` values to in-app screens |
| FCM device tokens | PARTIAL | `device-tokens` endpoints exist; Firebase/FCM credentials not configured |
| Secure token storage | DONE | `flutter_secure_storage` with SharedPreferences migration |
| File upload/multipart | PARTIAL | `ApiClient.postFile` + `file_picker` for chat attachments; avatar/logo/document pickers still need UI wiring |
| Role-based navigation | DONE | candidate/employer/admin shells all functional |
| Admin app management | DONE | mobile admin dashboard/jobs/companies/users/support via new `/api/v1/admin` endpoints; CMS/banners/master-data remain web-only |

## Remaining backend/app gaps

1. Email verification, OTP verification (`verify-otp` is still a 501 stub), and social login require provider credentials and should be implemented only when keys are configured.
2. Firebase Cloud Messaging needs `google-services.json` / `GoogleService-Info.plist` and `firebase_messaging` wiring before device tokens can be registered.
3. Universal/App Links for production need the real HTTPS domain added to `AndroidManifest.xml`/iOS associated domains; `jobportal://` custom scheme is implemented for testing.
4. Avatar/logo/document upload UI still needs `image_picker`/`file_picker` wiring to `profile/avatar`, `company/logo`, and `resumes/documents`.
5. Message attachment download endpoint exists; conversation UI should open it for non-image files.
6. Assessments and some admin CMS/master-data management remain web-only.
7. `payment_test_mode` must stay disabled in production; live Razorpay checkout needs the Razorpay Flutter SDK or web checkout.
