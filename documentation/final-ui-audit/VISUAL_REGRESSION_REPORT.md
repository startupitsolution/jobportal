# Visual Regression Report

- Baselines captured: screenshots/ 30 PNGs — 6 pages × {390,768 mobile; 1366,1440,1920 desktop}.
- Copied to documentation/final-ui-audit/screenshots/.
- Coverage: home, jobs, pricing, companies, job-detail, login.
- NOT yet covered by automation: authenticated dashboards (candidate/employer/admin),
  checkout, messages. Playwright browsers could not be downloaded on this network;
  headless Chrome used instead. Recommend installing Playwright later for CI diffing.
- Dynamic data (job counts, dates) will differ between runs — stabilize via seeded
  fixtures before enabling strict pixel diffs.
