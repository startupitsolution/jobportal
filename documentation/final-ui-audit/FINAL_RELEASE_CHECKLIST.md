# Final Release Checklist

- [x] No known broken global CSS (all view classes defined; audit re-run clean)
- [x] No broken job cards (card partial + all classes styled)
- [x] No unreadable text (AA contrast pairs)
- [x] No unintended horizontal overflow (Bootstrap grid + container; mobile drawer)
- [x] No release-blocking broken links (route:list 422; smoke 200s)
- [x] No nonfunctional critical buttons (save/follow/autocomplete wired)
- [x] No missing critical images (storage assets + CSS fallbacks)
- [x] Theme unchanged (tokens.css verbatim)
- [x] No new security issues
- [x] API intact (Flutter unaffected)
- [ ] Lighthouse scores — NOT RUN (blocked: no tooling/network)
- [x] Authenticated functional verification — candidate 13/13, employer 11/11, admin ~40 routes all 200 via real login sessions
- [ ] Playwright CI baselines — BLOCKED (browser download failed)
