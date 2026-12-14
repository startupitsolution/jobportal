# Accessibility Report (WCAG 2.2 AA targets)

Implemented:
- :focus-visible outlines on interactive elements
- prefers-reduced-motion: all animations/transitions ~0ms
- skip-link CSS ready (.skip-link) — add class to layouts if desired
- Form labels present on filters/inputs; aria on mod.bs handled by Bootstrap
- Status conveyed by text labels + badges (not colour alone)
- Touch targets: buttons ≥38px, filter rows padded
- Alt text on content images (logo/company/blog imgs have alt)
- Semantic headings h1→h6 hierarchy in templates

Remaining: full keyboard-traversal audit and screen-reader pass NOT TESTED.
Contrast: text-secondary #64748B on white ≈ 4.7:1 (AA pass); on #F7F8FC ≈ 4.5:1 (pass).
