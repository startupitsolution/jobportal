# Pending Issues

1. Lighthouse/Core-Web-Vitals lab run not performed (no lighthouse CLI; packagist/CDN
   network restricted). Recommend running `npx lighthouse` where network allows.
2. Playwright browser binaries failed to download — visual regression currently
   manual baselines via headless Chrome only.
3. Authenticated dashboard pages verified functionally (all routes 200 via real
   login sessions) but not screenshot — headless Chrome can't reuse curl cookies.
   Optional: capture logged-in screenshots manually or via Playwright storageState.
4. composer audit blocked by packagist timeout — re-run when network available.
5. Hero right column uses abstract cards (no licensed photo); app-store buttons are
   placeholders until real URLs configured.
6. Skip-link CSS exists but the .skip-link element is not yet inserted in layouts —
   optional a11y enhancement.
