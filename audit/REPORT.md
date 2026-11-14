# Audit report: Fakhar pottery shop (before)

Fakhar is a demo WooCommerce shop selling handmade pottery from Nabeul. It was **set up badly on purpose** (see [before/README.md](../before/README.md)) to look like a small shop that grew one plugin at a time. This report lists what the audit found, how bad each problem is, and the order to fix things in.

All numbers come from the files in [results/before/](results/before/) and can be rebuilt with the scripts in [scripts/](scripts/).

## Summary

- **The site is slow on phones.** Mobile performance scores between 37 and 55. The home page weighs **18.8 MB** and its main image takes **52 s** to show on a simulated 4G phone. Almost all of that weight is camera-size photos.
- **Every page loads code it does not use**: about 155 requests, 1 MB of unused JavaScript and 640 KB of unused CSS, on every page, from 11 plugins and a page builder.
- **The checkout asks too much.** 27 fields, 23 of them required, and you cannot buy without creating an account.
- **Search engines are told to stay away.** All 54 pages are `noindex`, none has a meta description or canonical URL, and there is no sitemap.
- **Accessibility looks fine on paper but is not.** Lighthouse gives 88 to 97, but keyboard users cannot see where they are, text contrast fails on every page, and quick-view buttons have no name.

## How it was measured

| Area | Tool | Script |
| --- | --- | --- |
| Performance, best practices | Lighthouse 13, mobile (simulated 4G) and desktop | `scripts/lighthouse.mjs` |
| Accessibility | axe-core in Playwright, plus a manual keyboard test | `scripts/axe.mjs` |
| Responsive | Playwright screenshots at 360, 768, 1024, 1440 px | `scripts/screenshots.mjs` |
| SEO | Own crawler (titles, descriptions, canonical, robots, alt text, broken links) | `scripts/crawl.mjs` |
| Checkout | Playwright places a real order and counts the fields | `scripts/checkout.mjs` |

Six pages were tested: home, shop, one category, one product, cart and checkout.

The site runs on PHP's built-in server on a laptop, so server response times (1.6 to 3.3 s) are higher than on real hosting. They are still useful to compare before and after on the same machine.

On Windows, Chromium tries IPv6 first for `localhost` and waits for each refused connection before falling back to IPv4, which made every request slower. The scripts now send `localhost` straight to `127.0.0.1` (see `CHROME_ARGS` in `scripts/config.mjs`), and the baseline below was measured again that way so the before and after numbers are comparable.

## Scorecard

Mobile Lighthouse scores (out of 100):

| Page | Performance | Accessibility | Best practices | SEO |
| --- | ---: | ---: | ---: | ---: |
| Home | 48 | 94 | 77 | 58 |
| Shop | 55 | 94 | 73 | 58 |
| Category | 55 | 94 | 73 | 58 |
| Product | 48 | 94 | 77 | 50 |
| Cart | 49 | 97 | 77 | 50 |
| Checkout | 37 | 88 | 77 | 54 |

Key mobile numbers:

| Page | LCP | Total blocking time | Page weight | Requests |
| --- | ---: | ---: | ---: | ---: |
| Home | 52.2 s | 327 ms | 18.8 MB | 188 |
| Shop | 10.6 s | 102 ms | 3.7 MB | 158 |
| Category | 11.0 s | 133 ms | 3.6 MB | 155 |
| Product | 50.1 s | 324 ms | 16.1 MB | 160 |
| Cart | 11.8 s | 287 ms | 4.4 MB | 159 |
| Checkout | 9.4 s | 730 ms | 4.4 MB | 159 |

Good LCP is under 2.5 s, good blocking time is under 200 ms.

## Findings

Severity: **High** = loses sales or blocks people, **Medium** = hurts but people get through, **Low** = clean-up.
Effort: **S** = under an hour, **M** = a few hours, **L** = a day or more.

### Performance

| # | Finding | Evidence | Severity | Effort |
| --- | --- | --- | --- | --- |
| P1 | Photos are uploaded straight from the camera and served at full size | Home: 14.8 MB of images out of 18.8 MB. Three snippets turn off WordPress's resizing, `srcset` and lazy loading | High | S |
| P2 | Home page slider and full-size gallery built with Elementor | LCP 52 s on mobile; the slider image is the LCP element and is not preloaded | High | M |
| P3 | Every plugin loads its CSS and JS on every page | 77 to 90 scripts and 53 to 69 stylesheets per page, ~1 MB unused JS, ~640 KB unused CSS | High | M |
| P4 | Render-blocking files in the `<head>` | 53 to 120 render-blocking resources per page; first paint at 8 to 9 s on mobile | High | M |
| P5 | jQuery loaded twice (WordPress copy + CDN copy in the `<head>`) for a date picker | Two jQuery builds; the second one replaces the first and breaks the date picker | Medium | S |
| P6 | Fonts and icons from third parties | 17 to 23 third-party requests per page (Google Fonts, Font Awesome, code.jquery.com); the Font Awesome plugin also asks for a `svg-with-js.css` file that returns 404 | Medium | S |
| P7 | No page caching, slow server response | 1.6 to 3.3 s server time; cart and checkout are the slowest | Medium | M |
| P8 | Images without width and height | Lighthouse `unsized-images` fails on home | Low | S |

### Checkout and UX

| # | Finding | Evidence | Severity | Effort |
| --- | --- | --- | --- | --- |
| C1 | An account is required to buy | Username and password are required fields | High | S |
| C2 | 27 fields, 23 required | Company, address line 2, e-mail twice, birthday, title, "how did you hear about us", order source | High | S |
| C3 | A second shipping address form is open by default | 9 extra shipping fields shown to everyone | High | S |
| C4 | Country list has 251 countries for a shop that ships in Tunisia | `countryOptions: 251` | Medium | S |
| C5 | Birthday date picker is broken | Caused by P5 | Low | S |
| C6 | Currency shows as `د.ت` on a French site | Should read `DT` | Low | S |
| C7 | Wishlist plugin calls the REST API on every page and gets a 401 | Console error on all pages, also lowers Best practices | Low | S |
| C8 | Phone number is optional on a cash-on-delivery shop | The delivery person has no way to reach the customer. Found while fixing the checkout | High | S |
| C9 | Bank transfer is listed first and selected by default | Most orders are paid in cash on delivery. Found while fixing the checkout | Low | S |

### SEO

| # | Finding | Evidence | Severity | Effort |
| --- | --- | --- | --- | --- |
| S1 | Whole site is `noindex` | "Discourage search engines" was left on; 54 of 54 pages | High | S |
| S2 | No meta descriptions | 54 of 54 pages | High | M |
| S3 | No sitemap | `/wp-sitemap.xml` returns 404: WordPress turns its sitemap off while the site is `noindex` | Medium | S |
| S4 | No canonical URLs, and `?products-per-page` creates duplicates | 54 of 54 pages without canonical (the product filter plugin removes WordPress's own canonical tag, see fix 03); 8 titles shared by 2 to 5 URLs | Medium | S |
| S5 | Five products with the same name | "Carreau peint à la main" × 5 | Medium | S |
| S6 | Broken links | Menu link to deleted `/promotions/`, footer link to unpublished `?page_id=61` | Medium | S |
| S7 | Images without alt text | 38 images | Medium | M |
| S8 | No Open Graph tags | Links shared on Facebook or WhatsApp show no image | Low | S |

### Accessibility

| # | Finding | Evidence | Severity | Effort |
| --- | --- | --- | --- | --- |
| A1 | Focus outline removed | Custom CSS `*:focus { outline: none !important; }`; tabbing through the menu shows nothing | High | S |
| A2 | Text contrast too low | 18 to 58 elements per page fail (pale pink accent, light grey text) | High | S |
| A3 | Quick-view buttons have no accessible name | 3 to 14 per page | Medium | S |
| A4 | Company field has no label | `#billing_company`, the only critical axe issue | Medium | S |
| A5 | Small tap targets on mobile | 10 to 56 per page at 360 px | Medium | M |
| A6 | Default English sidebar widgets on a French site | "Recent Posts", "Archives" | Low | S |

### Security and code

| # | Finding | Evidence | Severity | Effort |
| --- | --- | --- | --- | --- |
| X1 | Admin login is `admin` / `admin` | Guessable in seconds | High | S |
| X2 | Four plugins are out of date | Elementor, Essential Addons, Contact Form 7, Click to Chat | High | S |
| X3 | Code pasted from tutorials in a must-use plugin | Turns off image features, loads scripts from a CDN, reads `$_POST` without sanitising | Medium | M |
| X4 | Plugins that do the same job twice | Font Awesome plugin + theme icons, Essential Addons for a few widgets | Low | M |
| X5 | Site runs over HTTP | Lighthouse `is-on-https` fails (local setup, would be fixed by hosting) | Low | – |

## What responsive testing showed

No page scrolls sideways at any width, so the layout itself holds up. The problems on small screens are the ones above: heavy images, a very long checkout (4,900 px tall at 360 px) and small tap targets.

Screenshots are in [results/before/screenshots/](results/before/screenshots/).

## Fix plan

Ordered by impact for the effort. Each step is its own commit, and the site is measured again at the end.

| Step | Fixes | Expected result |
| --- | --- | --- |
| 1. Images | P1, P8: remove the snippets, regenerate sizes, convert to WebP, add `width`/`height` | Home under 2 MB, LCP drops sharply |
| 2. Home page | P2: replace the slider with one static hero image, preloaded | LCP under 2.5 s on mobile |
| 3. Plugins | P3, P5, P6, C5, C7, X2, X4: remove unused plugins, update the rest, load plugin assets only where needed, drop CDN jQuery, self-host fonts | Requests under 60, first paint under 3 s |
| 4. Checkout | C1 to C4, C6, C8, C9: guest checkout, remove extra fields, ship to billing address by default, Tunisia only | 3 steps, about 10 fields |
| 5. SEO | S1 to S8: allow indexing, sitemap, descriptions, canonical, unique product names, fix links, alt text | SEO score 90+ |
| 6. Accessibility | A1 to A6: restore focus outline, darker colours, name the buttons, label the field | No axe violations, accessibility 95+ |
| 7. Caching and security | P7, X1, X3: page cache, strong admin password, clean up the snippets | Faster server response, no obvious holes |

Targets for the "after" site, mobile:

| Metric | Before | Target |
| --- | --- | --- |
| Performance score | 37 to 55 | 90+ |
| LCP | 9.4 to 52.2 s | under 2.5 s |
| Home page weight | 18.8 MB | under 1.5 MB |
| Checkout fields | 27 (23 required) + account | about 10, guest checkout |
| Accessibility score | 88 to 97 | 95+ and no axe violations |
| SEO score | 50 to 58 | 90+ |
