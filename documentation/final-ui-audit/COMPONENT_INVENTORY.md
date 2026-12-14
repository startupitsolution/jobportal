# Component Inventory

Verified classes → stylesheet part. Bootstrap 5.3 utilities/components are used natively.

## Global
- Layout: .dashboard-layout, .sidebar, .topbar, .main-content, .site-header, .site-footer → dashboard.css / website-core / website-footer
- Buttons: .btn-primary/.btn-soft/.btn-outline-*, .btn-icon, .icon-btn → base.css
- Forms: .form-control/.form-select (Bootstrap), .filter-check, .resume-select, .role-option → base/website-components
- Feedback: .status-badge + .status-*, .alert-*, .toast, .empty-state, .skeleton → website-components/interactions
- Nav: .sidebar-link/.sidebar-section, .nav-link, .dropdown-menu, .breadcrumb → dashboard/base

## Website
- Hero: .hero, .hero-title, .gradient-text, .hero-search, .search-field, .keyword-chip, .hero-stats/.kpi-card, .hero-card-1/2/3, .hero-visual → website-core/components
- Sections: .section, .section-alt, .section-header, .section-title/.section-subtitle, .page-hero* → components
- Cards: .job-card (+header/logo/meta/skills/footer/flags/posted), .job-mini-card, .category-card, .company-card/logo-wrap/avatar/info, .candidate-card/avatar, .testimonial-card, .blog-card, .template-card, .soft-card, .info-card, .completion-card → components
- Job detail: .job-page-*, .job-overview dl, .job-check, .apply-card, .resume-select, .benefit-chip, .skill-chip(.lg/.sm), .flag-* → components
- Pricing: .pricing-card/.featured, .pricing-badge/name/price/features, .pricing-toggle/.toggle-btn → dashboard.css/components
- Messaging: .chat-container/sidebar/item/avatar/main/header/messages/bubble-wrap/bubble/input-bar/time/attachment → components
- Auth: .auth-page/visual/form-side/card/title/subtitle/divider → dashboard.css
- Misc: .notification-item/.notif-icon, .role-picker/.role-option/.role-icon/.role-name/.role-desc, .how-num/.how-step, .stat-mini, .gradient-icon, .step-num, .feature-icon, .circular-chart, .contact-item/.contact-row, .doc-item/.exp-item/.edu-item, .invoice-box, .timeline-dot, .notes-list, .review-item, .interview-item/.interview-date, .list-item, .question-row, .xsmall, .text-teal, .verified-badge(-lg), .city-chip, .industry-chip, .popular-searches → components

## Dashboards
- KPI: .kpi-card/.kpi-icon(.kpi-purple/blue/teal/green/amber)/.kpi-value/.kpi-label
- Filters: .filter-panel, .filter-group(-title), .filter-input, .filter-check
- Data: .table-responsive (Bootstrap), .pagination, .nav-pills
- Kanban: .kanban-board/col/card; Chat: .chat-layout/list/item/messages/bubble; Timeline: .timeline/timeline-item

## States
- Loading: .skeleton/.skeleton-text/.skeleton-card, .spinner-border
- Empty: .empty-state (+icon/h5/p)
- Error pages: resources/views/errors/{401,403,404,419,429,500,503}.blade.php (branded)
- Success: session alerts in layouts + App.toast()

## Interactive JS (public/js/app.js)
- App.fetch (CSRF JSON), App.toast, App.confirmModal, App.debounce
- window.JP alias for legacy views
- Sidebar mobile toggler + backdrop
- [data-autosubmit], [data-select-all], form[data-ajax]
- .save-btn (save/unsave job + pop animation)
- .follow-btn (follow/unfollow company, POST toggle)
- input[data-autocomplete="jobs"] → /api/v1/jobs live suggestions
