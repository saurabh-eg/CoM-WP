# Step 8: speed, before and after

Measured with `python tools/measure.py <label>` on LocalWP: it counts what the browser has to download and how long the server takes to answer. Raw numbers: `before.json`, `after.json`.

## Home

| | Before | After |
|---|---:|---:|
| Server response (TTFB) | 3137 ms | 74 ms |
| Requests (HTML, CSS, JS, images) | 48 | 33 |
| Stylesheets | 17 | 10 |
| CSS (transfer) | 41.4 KB | 19.5 KB |
| Inline CSS | 13.5 KB | 0.9 KB |
| Scripts | 14 | 6 |
| JavaScript (transfer) | 280.5 KB | 222.8 KB |
| Render-blocking files | 18 | 10 |
| Third-party hosts | fonts.googleapis.com | none |

## Courses

| | Before | After |
|---|---:|---:|
| Server response (TTFB) | 2887 ms | 69 ms |
| Requests (HTML, CSS, JS, images) | 32 | 15 |
| Stylesheets | 14 | 6 |
| CSS (transfer) | 56.1 KB | 15.1 KB |
| Inline CSS | 13.5 KB | 0.9 KB |
| Scripts | 9 | 0 |
| JavaScript (transfer) | 143.2 KB | 0.0 KB |
| Render-blocking files | 15 | 6 |
| Third-party hosts | fonts.googleapis.com | none |

## Course

| | Before | After |
|---|---:|---:|
| Server response (TTFB) | 3043 ms | 55 ms |
| Requests (HTML, CSS, JS, images) | 28 | 11 |
| Stylesheets | 14 | 6 |
| CSS (transfer) | 56.1 KB | 15.1 KB |
| Inline CSS | 13.5 KB | 0.9 KB |
| Scripts | 10 | 1 |
| JavaScript (transfer) | 143.7 KB | 0.6 KB |
| Render-blocking files | 15 | 6 |
| Third-party hosts | fonts.googleapis.com | none |

## Contact

| | Before | After |
|---|---:|---:|
| Server response (TTFB) | 2955 ms | 105 ms |
| Requests (HTML, CSS, JS, images) | 34 | 19 |
| Stylesheets | 18 | 11 |
| CSS (transfer) | 39.0 KB | 17.1 KB |
| Inline CSS | 13.5 KB | 0.9 KB |
| Scripts | 13 | 5 |
| JavaScript (transfer) | 279.9 KB | 222.2 KB |
| Render-blocking files | 19 | 11 |
| Third-party hosts | fonts.googleapis.com | none |

## What changed

1. **Page cache** (WP Super Cache): anonymous visitors get stored HTML; PHP doesn't build the page. Logged-in users, anyone with a cart, checkout and URLs with query strings are never cached. Cache lifetime is 1 hour, shorter than the 12-24 h life of the enquiry form's nonce.
2. **Fonts self-hosted**: 3 Google Fonts stylesheets (Elementor asked for all 18 weights of each family) replaced by 9 WOFF2 files in the theme, Latin subsets only, with the two above-the-fold weights preloaded.
3. **Only what each page uses**: WooCommerce CSS/JS only on store pages, block-editor CSS only on block content, Hello's header/footer CSS and menu script removed (we replaced its header), no emoji script, no jQuery Migrate, order-attribution tracking off.
4. **Nothing blocks rendering in `<head>` except CSS**: jQuery moved to the footer.
5. **Images**: the hero image and the first row of course cards load with `fetchpriority="high"`; everything below the fold stays lazy. The YouTube player stays a click-to-load facade.
6. **Production headers**: `.htaccess` compression and 1-year browser caching for versioned static files (LocalWP's Apache lacks the modules, so they only apply on the live server).

LocalWP note: uncached pages take ~3 s because LocalWP doesn't enable OPcache for Apache sites on Windows. Production hosting runs OPcache; switching the Local site to nginx does too.
