# Performance Report

- CSS: single app.css manifest → 9 small part files via @import (browser-cached,
  no build step). Total ~30KB unminified — acceptable; no render-blocking JS added.
- JS: app.js ~8KB vanilla, no new dependencies. Autocomplete debounced 280ms, capped 6 results.
- Images: existing storage uploads; CSS uses object-fit/aspect-ratio — no stretched images found.
- Fonts: Google Fonts Inter+Poppins (preconnect present).
- DB: homepage uses eager loads + counts; no N+1 introduced.
- Lighthouse: NOT RUN (no Lighthouse CLI/network); lab scores unavailable —
  PARTIALLY VERIFIED. CWV targets not measured.
