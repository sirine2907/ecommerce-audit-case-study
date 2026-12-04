# Results, fix by fix

The after site is measured again after each fix, with the same scripts and on the same laptop as the [baseline](REPORT.md#scorecard). Each step's files are in `results/after-NN-name/`.

Lighthouse scores move a few points between runs on this setup, so the page weight and LCP columns say more than a small score change.

## 01: Images (P1, P8)

Removed the three snippets that turned off WordPress's image handling, saved resized copies as WebP, and rebuilt every photo's sizes. Files: [after/fixes/01-images.sh](../after/fixes/01-images.sh), [after/mu-plugins/fakhar-snippets.php](../after/mu-plugins/fakhar-snippets.php).

Mobile:

| Page | Weight before | Weight after | LCP before | LCP after | Performance |
| --- | ---: | ---: | ---: | ---: | ---: |
| Home | 18.8 MB | 6.3 MB | 52.2 s | 20.7 s | 48 → 50 |
| Shop | 3.7 MB | 4.2 MB | 10.6 s | 11.1 s | 55 → 54 |
| Category | 3.6 MB | 3.9 MB | 11.0 s | 11.0 s | 55 → 52 |
| Product | 16.1 MB | 4.2 MB | 50.1 s | 23.3 s | 48 → 52 |
| Cart | 4.4 MB | 4.4 MB | 11.8 s | 12.6 s | 49 → 48 |
| Checkout | 4.4 MB | 4.4 MB | 9.4 s | 9.8 s | 37 → 42 |

Desktop home: 40.8 MB → 8.8 MB, LCP 8.2 s → 3.8 s.

What this shows:

- The two pages with big photos lost 12 to 13 MB each and their LCP more than halved.
- The home page still loads camera originals for the slider and gallery, because Elementor saved the full image URLs. That is fix 02.
- Shop and category got a little heavier: with `srcset` back, a phone screen picks the 600 px copy instead of the 300 px one. That is the browser choosing a sharp image for the screen, which is what `srcset` is for.
- Scores barely moved. Nothing paints before 8 to 9 s on mobile because of the 53 to 120 render-blocking files, so LCP cannot drop below that until fix 03.
- Mobile product SEO showed 42 instead of 50 in this run because Lighthouse could not fetch `robots.txt` in time (the PHP server answers one request at a time). Nothing about SEO changed in this fix.

## 02: Home page (P2)

The home page was the only page built with Elementor. It is rebuilt with WordPress blocks, with the same sections in the same order. The three-photo slider becomes one cover photo, and the gallery uses 768 px copies. WordPress now adds `srcset`, sizes and lazy loading to every image, and gives the hero `fetchpriority="high"`. File: [after/fixes/02-home-page.php](../after/fixes/02-home-page.php).

Only the home page changed, so only the home page was measured.

| Home page | Before | After fix 01 | After fix 02 |
| --- | ---: | ---: | ---: |
| Mobile weight | 18.8 MB | 6.3 MB | 4.0 MB |
| Mobile images | 14.8 MB | 2.3 MB | 0.6 MB |
| Mobile LCP | 52.2 s | 20.7 s | 14.0 s |
| Requests | 188 | 188 | 158 |
| Desktop LCP | 8.2 s | 3.8 s | 2.9 s |
| Mobile performance | 48 | 50 | 51 |

What this shows:

- The home page is now 4.7 times lighter than at the start, and 30 requests (the slider and gallery scripts) are gone.
- On desktop, LCP is close to the 2.5 s target.
- On mobile, the page still paints nothing for 8.6 s. The 53 render-blocking files are now the main problem, and the next fix deals with them.
- Elementor is no longer used by any page, but it still loads its files everywhere. Removing it is part of fix 03.

## 03: Plugins (P3 to P6, C5, C7, X2, X4)

Removed six plugins that nothing used any more or that cost more than they gave: Elementor and its add-on pack (no page uses them after fix 02), the product filter (installed but never set up, yet it loaded 46 files on every page), quick view, the wishlist (no list was ever saved, and it caused a 401 error on every page), and the Font Awesome plugin. Updated the two plugins that were behind. Replaced the CDN copy of jQuery with the date picker WordPress already ships, loaded on the checkout only. Contact Form 7 now loads only on the two pages with a form. The theme serves its Google Fonts from the shop's own server. Files: [after/fixes/03-plugins.sh](../after/fixes/03-plugins.sh), [after/mu-plugins/fakhar-snippets.php](../after/mu-plugins/fakhar-snippets.php).

Mobile:

| Page | Performance | First paint | LCP | Weight | Requests |
| --- | ---: | ---: | ---: | ---: | ---: |
| Home | 48 → 61 | 9.3 → 5.7 s | 52.2 → 9.3 s | 18.8 → 1.9 MB | 188 → 64 |
| Shop | 55 → 61 | 8.6 → 5.6 s | 10.6 → 8.9 s | 3.7 → 2.0 MB | 158 → 59 |
| Category | 55 → 62 | 8.3 → 5.4 s | 11.0 → 7.7 s | 3.6 → 1.8 MB | 155 → 56 |
| Product | 48 → 61 | 8.7 → 5.4 s | 50.1 → 10.9 s | 16.1 → 2.2 MB | 160 → 65 |
| Cart | 49 → 56 | 9.0 → 5.9 s | 11.8 → 9.5 s | 4.4 → 2.3 MB | 159 → 62 |
| Checkout | 37 → 53 | 9.4 → 6.8 s | 9.4 → 6.8 s | 4.4 → 2.4 MB | 159 → 65 |

Before → after fix 03, so the first two fixes are included.

Desktop performance is now 85 to 93 on every page (it was 60 to 77). Best practices went from 73 to 77 up to 100 on every page, because the console errors, the 404 and the third-party files are gone.

| Every page | Before | After |
| --- | ---: | ---: |
| Third-party requests | 17 to 23 | 0 |
| Unused JavaScript | 0.9 to 1.2 MB | 75 to 127 KB |
| Render-blocking files | 53 to 120 | 18 to 38 |

What this shows:

- This fix did more for speed than the two image fixes together. Most of the time went to files the pages never used.
- A test order still goes through, so removing the plugins broke nothing in the checkout.
- One thing went wrong while testing it: turning off the theme's copy of Font Awesome left two empty boxes where the product zoom and sort menu icons were. The theme still uses those icons, so that copy stays. It is served from the shop's own server, so it costs no third-party request.
- Mobile is still at 53 to 62. Two things are left: the server takes 1.6 to 3 s to answer (fix 07, page caching), and the theme and WooCommerce still load about 450 KB of CSS that each page mostly does not use.

## 04: Checkout (C1 to C4, C6, C8, C9)

Guest checkout. The extra fields are gone: e-mail twice, birthday, title, "how did you hear about us", company, address line 2 and region. The postcode is optional, and the second address form stays closed unless the customer asks for it. Tunisia is the only country, prices show "DT" instead of "د.ت", and the old date picker is gone with its field. Files: [after/fixes/04-checkout.sh](../after/fixes/04-checkout.sh), [after/mu-plugins/fakhar-snippets.php](../after/mu-plugins/fakhar-snippets.php).

Two more problems showed up while testing this fix, and are now in the report:

- **C8:** the phone number was optional. On a cash-on-delivery shop it is how the delivery person reaches the customer, so it is now required.
- **C9:** bank transfer was selected by default. Cash on delivery now comes first.

Measured with `scripts/checkout.mjs`, which adds a product to the cart and places a real order:

| | Before | After |
| --- | ---: | ---: |
| Fields shown | 27 | 9 |
| Required fields | 23 | 7 |
| Account required | Yes | No |
| Countries in the list | 251 | 1 |
| Time for the script to place an order | 64 s | 24 s |
| Pages from product to confirmation | 4 | 4 |

The 9 fields: first name, last name, country (one choice), street, city, postcode (optional), phone, e-mail, order notes (optional).

Lighthouse, cart and checkout only (the pages this fix touched):

| Page | Mobile performance | Mobile accessibility | Desktop performance |
| --- | ---: | ---: | ---: |
| Cart | 56 → 58 | 97 → 97 | 93 → 93 |
| Checkout | 53 → 55 | 88 → 92 | 89 → 90 |

Compared with fix 03. Accessibility on the checkout went up because the company field, which had no label (A4), is gone.

The page count stays at 4 (product, cart, checkout, confirmation), which is already the "3 steps" of the brief once the product page is left out. What changed is how much each step asks.

## 05: SEO (S1 to S8)

Search engines are allowed in again, and WordPress's own sitemap is back on, without the author pages that would show the admin's user name. A few lines in the snippets file print, without an SEO plugin:

- a meta description on every page that should be found, taken from the product's description, the category's description or the page's excerpt;
- a canonical URL on the shop and category pages;
- Open Graph tags, so a shared link shows a title, a description and a photo.

The data needed fixing too:

- The five products called "Carreau peint à la main" got their own names and descriptions. Their old URLs redirect to the new ones.
- Every product photo got alt text.
- The five categories got descriptions.
- The "Livraison et retours" page was written and published, and the Promotions page from the menu exists again.
- The About page's two camera originals became resized image blocks with alt text.
- WordPress's sample page and "Hello world!" post were deleted.

Files: [after/fixes/05-seo.php](../after/fixes/05-seo.php), [after/mu-plugins/fakhar-snippets.php](../after/mu-plugins/fakhar-snippets.php).

Crawl of the whole site (`scripts/crawl.mjs`):

| | Before | After |
| --- | ---: | ---: |
| Pages crawled | 54 | 51 |
| Pages telling search engines to stay away | 54 | 1 (the cart, on purpose) |
| Pages without a meta description | 54 | 1 (the cart) |
| Pages without a canonical URL | 54 | 0 |
| Pages with Open Graph tags | 0 | 50 |
| Images without alt text | 38 | 0 |
| Broken links | 2 | 0 |
| Sitemap | 404 | 200 |

Lighthouse SEO score:

| Page | Mobile | Desktop |
| --- | ---: | ---: |
| Home | 58 → 100 | 58 → 100 |
| Shop | 58 → 100 | 58 → 100 |
| Category | 58 → 100 | 58 → 100 |
| Product | 50 → 92 | 50 → 92 |
| Cart | 50 → 54 | 50 → 54 |
| Checkout | 54 → 58 | 54 → 58 |

What this shows:

- Cart and checkout stay low on purpose. WooCommerce tells search engines not to index them, and Lighthouse counts that against the score. Nobody should land on a checkout from Google.
- The product page loses points for its quantity − and + buttons, which the theme builds as `javascript:void(0)` links. They are also a problem for keyboard users, so they are part of fix 06.
- The crawler still finds titles shared by 2 to 4 URLs. These are the `?products-per-page=12/24/all` versions of the shop and category pages, and all of them now point their canonical URL to the real page, which is how search engines are told they are one page.
- While doing this fix it turned out that the canonical URL was missing because the unused product filter plugin removed WordPress's own tag on every page. Removing that plugin in fix 03 had already brought it back on single pages.

## 06: Accessibility (A1 to A6)

The shop can now be used with a keyboard, and its text can be read. Files: [after/fixes/06-accessibility.php](../after/fixes/06-accessibility.php), [after/mu-plugins/fakhar-snippets.php](../after/mu-plugins/fakhar-snippets.php).

- **A1, focus outline.** The Customizer's extra CSS began with `*:focus { outline: none !important; }`. It is gone, and the focused link, button or field now gets a 2 px terracotta outline. It shows only when the keyboard is used, not on mouse clicks.
- **A2, contrast.** The pale pink `#e9b8a0` (1.8:1 on white) was used for links, prices and the logo. It stays on borders and backgrounds. Text in the brand colour now uses a darker terracotta, `#9c4f35` (5.9:1). The body text went from light grey `#a3a3a3` in a thin weight to `#595959` (7:1) in the normal weight. The theme's own pale greys and greens (product categories, prices, "in stock", crossed-out prices, tabs) were darkened as well. Buttons were the theme's default teal and are now terracotta too, so the shop has one accent colour.
- **A3, A4.** Already fixed by earlier steps: the quick-view buttons left with their plugin in fix 03, and the unlabelled company field was removed in fix 04.
- **A5, tap targets.** Links in the top bar, breadcrumbs, product cards and footer got padding to reach 24 px. Radio buttons and checkboxes went from 13 px to 20 px.
- **A6, sidebar.** WordPress's default "Recent Posts", "Recent Comments" and "Archives" widgets, in English, became a product search and the list of product categories, in French.

Found while doing this fix:

- The quantity − and + were links to `javascript:void(0)`, added by the theme's script. They are now real buttons with a name ("Enlever un", "Ajouter un"). The theme's script still makes them work. This is also why the product page's SEO score goes from 92 to 100.
- The cookie banner's button was teal with white text (2.9:1). It is terracotta now.
- On the home page, the three "Livraison rapide / Paiement à la livraison / Fait main" headings were level 3 right after the level 1 title. They are level 2.
- The shop's previous/next page arrows had no name for screen readers, and WooCommerce's coupon link announced different words from the ones on screen.
- Links inside a sentence are underlined, so they don't rely on colour alone.

axe-core (`scripts/axe.mjs`), elements that fail, phone:

| Page | Before | After fix 05 | After fix 06 |
| --- | ---: | ---: | ---: |
| Home | 70 | 45 | 0 |
| Shop | 71 | 59 | 0 |
| Category | 38 | 33 | 0 |
| Product | 31 | 28 | 0 |
| Cart | 18 | 18 | 0 |
| Checkout | 34 | 22 | 0 |

Desktop is also 0 on every page.

Keyboard test, now a script (`scripts/keyboard.mjs`) instead of the manual check in the audit:

| | Before | After |
| --- | --- | --- |
| Focus visible on the first 6 Tab stops | 0 of 6 | 6 of 6 |
| Quantity + reachable with Tab and works with Enter | link to `javascript:void(0)` | yes, 1 → 2 |
| `javascript:` links on the product page | the − and + of each quantity field | 0 |

Tap targets smaller than 24 px at 360 px wide (`scripts/screenshots.mjs`):

| Page | Before | After |
| --- | ---: | ---: |
| Home | 35 | 1 |
| Shop | 56 | 1 |
| Category | 33 | 1 |
| Product | 25 | 2 |
| Cart | 10 | 2 |
| Checkout | 15 | 7 |

The ones left are allowed by WCAG 2.5.8: the "skip to content" link, which is hidden until it gets focus; links inside a sentence; and the checkout's radio buttons and checkboxes, whose label is part of what can be tapped.

Lighthouse accessibility score:

| Page | Mobile | Desktop |
| --- | ---: | ---: |
| Home | 94 → 100 | 94 → 100 |
| Shop | 94 → 100 | 94 → 100 |
| Category | 94 → 100 | 94 → 100 |
| Product | 94 → 100 | 94 → 100 |
| Cart | 97 → 100 | 97 → 100 |
| Checkout | 88 → 99 | 91 → 99 |

What this shows:

- Checkout stays at 99 because WooCommerce's own template puts "Détails de facturation" in a level 3 heading under the level 1 page title. Changing it means overriding the template, which isn't worth it for one point.
- Lighthouse found the cookie banner and heading problems that the axe script didn't. The axe script runs on pages where the cookie banner had already been closed, and it doesn't check heading order. Using both tools is what caught them.
- Performance moved by 1 to 9 points (mobile home 59, shop 58, product 56, checkout 50). The new sidebar adds two small stylesheets (12 to 34 KB per page), but most of the change is server time, which varied by 0.4 to 0.8 s between runs. While measuring, it turned out why: WooCommerce schedules a job every minute, WordPress runs it by calling itself, and the local PHP server can only answer one request at a time, so a page now and then waits for that call to finish. Fix 07 deals with this.

## 07: Caching and security (P7, X1, X3)

Files: [after/fixes/07-cache-and-security.sh](../after/fixes/07-cache-and-security.sh), [after/fixes/07-cache-and-security.php](../after/fixes/07-cache-and-security.php), [after/mu-plugins/fakhar-snippets.php](../after/mu-plugins/fakhar-snippets.php).

- **P7, page cache.** [Cache Enabler](https://wordpress.org/plugins/cache-enabler/) saves each page as an HTML file the first time it is opened and sends that file to the next visitors without running WordPress again. It doesn't cache the cart, checkout and account pages, or visitors who are logged in or have something in their cart, so the cart count in the header stays right. The cache is cleared when a product, category or plugin changes, when stock changes after an order, and in any case every 12 hours.
- **P7, scheduled tasks.** WooCommerce has a task that runs every minute. WordPress runs these tasks by calling its own address while a visitor's page is loading, and on a busy server that visitor waits. This is turned off (`DISABLE_WP_CRON`). On a host, a cron job runs the tasks every 5 minutes instead, with `wp cron event run --due-now`.
- **X1, admin account.** The only administrator was `admin` / `admin`. A new administrator, `gerance-fakhar`, has a random 24-character password, and the old account is deleted, with its pages and products moved to the new one. The password is in `.local/admin-login.txt`, outside the repository.
- **X3, snippets.** Most of the clean-up happened along the way: the image snippets went in fix 01, the CDN jQuery in fix 03, and the checkout fields with the e-mail check that read `$_POST` without sanitising it in fix 04. The file now says what was removed and where, and it stops if it's opened directly instead of loaded by WordPress.

To check the cache doesn't break the shop, the checkout test (`scripts/checkout.mjs`) placed an order (9 fields, guest, confirmation page), and a script checked that once a product is in the cart, pages skip the cache and the header shows 1 item.

Server response time (the time before the first byte of the page arrives):

| Page | After fix 06 | After fix 07 |
| --- | ---: | ---: |
| Home | 2.1 s | 24 ms |
| Shop | 2.2 s | 16 ms |
| Category | 2.3 s | 20 ms |
| Product | 2.1 s | 17 ms |
| Cart | 2.2 s | 2.1 s (never cached) |
| Checkout | 2.0 s | 2.2 s (never cached) |

First paint as it happened on the laptop, before Lighthouse's phone simulation:

| Page | After fix 06 | After fix 07 |
| --- | ---: | ---: |
| Home | 2.5 s | 0.4 s |
| Shop | 4.6 s | 0.4 s |
| Category | 2.7 s | 0.4 s |
| Product | 2.6 s | 0.4 s |

Lighthouse performance score:

| Page | Mobile | Desktop |
| --- | ---: | ---: |
| Home | 59 → 56 | 87 → 93 |
| Shop | 58 → 59 | 85 → 90 |
| Category | 60 → 58 | 85 → 93 |
| Product | 56 → 59 | 83 → 85 |
| Cart | 53 → 49 | 91 → 92 |
| Checkout | 50 → 45 | 89 → 88 |

What this shows:

- The server is now about 100 times faster on every page that can be cached, and the page actually appears 2 to 4 seconds sooner. The desktop score shows it.
- The mobile score doesn't. Lighthouse's mobile score is not measured on a real phone: it estimates how the page would load on a slow 4G phone. In that estimate the page still waits about 5.6 s for 20 to 25 stylesheets and scripts that block the first paint, about 470 KB of it CSS the page doesn't use (theme, WooCommerce and plugin files). That is now the biggest cost on mobile. Fixing it means removing the unused CSS or inlining the critical part, which is a theme-level job and is left out of this audit.
- Cart and checkout can't be cached, because each visitor's cart is different. Their scores moved by a few points between runs; the server time is the same as before.
- Two measuring changes: Lighthouse now clears cookies before each page that doesn't need a cart, because cookies left by the cart runs made later pages skip the cache. And the cache was warmed with one visit per page before measuring, as it would be on a shop with visitors.

## 08: CSS and scripts that held up the first paint (P3, P4)

Not in the original plan. After fix 07 the server answered in 20 ms, but on a phone the page still showed nothing for 5.6 s: the browser waited for about 15 stylesheets (500 KB, most of it for things that aren't on the screen) and 5 scripts before drawing anything. Files: [after/fixes/08-render-blocking.sh](../after/fixes/08-render-blocking.sh), [after/mu-plugins/fakhar-snippets.php](../after/mu-plugins/fakhar-snippets.php), [audit/scripts/critical-css.mjs](scripts/critical-css.mjs), [after/critical-css/](../after/critical-css/).

Measured as part of the final measurement below, in [results/final-after/](results/final-after/).

- **CSS for the top of the page, in the page.** A script opens each kind of page (home, shop, product, cart, checkout, plain page) on a phone and on a desktop, and keeps the rules from the theme's and plugins' stylesheets that style something near the top. That is 44 to 67 KB per kind of page, printed in the `<head>`.
- **The full stylesheets load without making the page wait.** They are loaded as `media="print"`, which doesn't block, and switched on when they arrive. Without JavaScript, a `<noscript>` copy loads them normally.
- **Scripts at the end of the page.** The 5 scripts that were in the `<head>` (jQuery and the ones that need it) now load after the content.

To check that nothing looks different, every page's first screen was screenshotted at 412 and 1350 px twice: normally, and with every stylesheet file blocked so only the CSS in the page applied. The two matched, apart from the cookie banner on the checkout, which shows a moment later. The keyboard and checkout tests still pass.

Found while doing this fix (not in the audit):

- **The product page's top-priority image was the wrong one.** The arrows to the previous and next product show a small photo on hover. The theme asks for an image size, `shop_thumbnail`, that WooCommerce no longer has, so WordPress gave it the full 2560 px photo (538 KB). As the first image on the page it got `fetchpriority="high"`, and the product's own photo didn't. It now gets the 100 px thumbnail, and the product photo is the top-priority image.
- **Two photos per product card.** On the shop and category pages the theme loaded a second photo per product, shown only when the mouse is over the card ("Image Swap"). On a phone there is no mouse. One photo per card now: the shop page loads 539 KB of images instead of 731 KB.
- **Extra photos while the page was half styled.** The first version kept only the rules for the first screen. Further down, the page wasn't laid out yet, so the browser started loading lazy photos it would normally skip, and loaded some twice at two sizes (home page: 21 images, 1.4 MB, instead of 7 and 564 KB). The script now keeps the rules for the first 2,500 px below the screen, the distance at which Chrome starts loading lazy images on a slow connection.

Mobile, after fix 07 → after fix 08:

| Page | Performance | First paint | Speed index | LCP |
| --- | ---: | ---: | ---: | ---: |
| Home | 56 → 61 | 5.7 → 1.8 s | 5.7 → 2.1 s | 9.3 → 9.0 s |
| Shop | 59 → 72 | 5.7 → 2.0 s | 5.7 → 2.0 s | 7.5 → 7.6 s |
| Category | 58 → 70 | 5.6 → 1.8 s | 5.6 → 1.9 s | 7.4 → 8.1 s |
| Product | 59 → 52 | 5.6 → 2.1 s | 5.6 → 2.7 s | 11.1 → 11.8 s |
| Cart | 49 → 54 | 5.9 → 1.9 s | 6.5 → 5.4 s | 8.0 → 7.4 s |
| Checkout | 45 → 78 | 6.8 → 2.0 s | 7.3 → 6.0 s | 6.8 → 2.0 s |

Desktop performance: 85 to 93 → 91 to 97. Files that block the first paint: 20 to 38 → 0 on every page except the checkout, where Lighthouse still lists 22. They are the scripts that now load at the end of the page; I haven't found why it counts them there and not on the other pages, and the checkout's first paint is 2.0 s like the others.

What this shows:

- Pages now show something about 3.5 to 4.5 seconds sooner on a phone. That is the change a customer would notice most.
- The score didn't rise as much, and fell on the product page, because of **Total Blocking Time**. Lighthouse only counts long tasks that happen after the first paint. Before this fix nothing was painted until 5.6 s, so the work done by the theme's scripts and styles happened "before" and wasn't counted. Now the first paint comes earlier and the same work counts. Chrome's own counters, on a 4x slower CPU, show the same amount of work with and without this fix: about 1.6 to 2 s. Lighthouse's estimate of it also moves by several hundred ms between runs on this laptop, where Chrome and the PHP server share the same processor, so the mobile scores move by up to 15 points from one run to the next.
- **LCP is still 7 to 12 s on a phone.** The main photo waits for bandwidth: in Lighthouse's slow-4G estimate it shares the connection with the full stylesheets (500 KB) and the scripts, and on product pages with the full-size photo WooCommerce loads for its zoom (371 KB). The PHP server used here sends every file uncompressed; a normal host compresses CSS and JavaScript to about a fifth of their size, but that is hosting, not the shop, and it wasn't measured.
- After a theme or plugin update, `critical-css.mjs` has to be run again. It takes a minute.

Measuring changes made during this fix: the checkout test waits for WooCommerce's "processing" layer to go before ticking the terms box; the axe script waits for fade-in animations to finish (it measured the cookie banner half transparent and reported low contrast); Lighthouse starts a new Chrome and repeats a run if Chrome drops the connection, and `FORMS=desktop` measures only one form factor.

The final measurement also found two things fix 06 had missed, now added to [06-accessibility.php](../after/fixes/06-accessibility.php): the "conditions générales" link in the checkout's terms sentence wasn't underlined, and the cookie banner's close button was 20 px.

## Final measurement: before and after, same day

Both shops measured again on 3 and 4 December 2026 with the final version of every script, one after the other on the same laptop. Results in [results/final-before/](results/final-before/) and [results/final-after/](results/final-after/).

The before numbers are close to the audit's, with one exception: the home page's LCP came out at 84.6 s instead of 52.2 s. For a page of 18.8 MB, Lighthouse's slow-4G estimate is very sensitive to the order of the downloads; both numbers mean "never, in practice".

Mobile:

| Page | Performance | First paint | LCP | Weight | Requests |
| --- | ---: | ---: | ---: | ---: | ---: |
| Home | 46 → 61 | 9.2 → 1.8 s | 84.6 → 9.0 s | 18.8 → 2.0 MB | 188 → 66 |
| Shop | 55 → 72 | 8.4 → 2.0 s | 12.0 → 7.6 s | 3.7 → 1.9 MB | 158 → 59 |
| Category | 52 → 70 | 8.3 → 1.8 s | 11.4 → 8.1 s | 3.6 → 1.8 MB | 155 → 58 |
| Product | 50 → 52 | 8.7 → 2.1 s | 50.1 → 11.8 s | 16.1 → 2.2 MB | 160 → 67 |
| Cart | 42 → 54 | 9.0 → 1.9 s | 10.8 → 7.4 s | 4.4 → 2.4 MB | 159 → 64 |
| Checkout | 32 → 78 | 9.4 → 2.0 s | 9.4 → 2.0 s | 4.4 → 2.4 MB | 159 → 65 |

Desktop performance: 59 to 77 → 91 to 97.

| Every page | Before | After |
| --- | ---: | ---: |
| Server response, pages that can be cached | 1.6 to 2.0 s | 15 to 22 ms |
| Files that block the first paint | 53 to 120 | 0 (checkout: see fix 08) |
| Third-party requests | 17 to 26 | 0 |
| Unused JavaScript | 0.9 to 1.2 MB | 75 to 127 KB |
| Unused CSS (not blocking any more) | 615 to 675 KB | 493 to 510 KB |
| Lighthouse accessibility | 88 to 97 | 99 to 100 |
| Lighthouse best practices | 73 to 77 | 100 |
| Lighthouse SEO (home, shop, category, product) | 50 to 58 | 100 |
| Elements failing axe, phone | 18 to 72 | 0 |
| Tap targets under 24 px at 360 px | 13 to 58 | 1 to 7 (allowed by WCAG 2.5.8) |
| Focus visible on the first 6 Tab stops | 0 of 6 | 6 of 6 |
| `javascript:` links on the product page | 4 | 0 |

Checkout (`scripts/checkout.mjs`): 27 fields and 23 required, with an account → 9 fields and 7 required, as a guest; 251 countries → 1; 74 s → 29 s for the script to place an order.

Crawl (`scripts/crawl.mjs`): pages telling search engines to stay away 54 → 1 (the cart), without a description 54 → 1, without a canonical URL 54 → 0, with Open Graph tags 0 → 50, images without alt text 38 → 0, broken links 2 → 0, sitemap 404 → 200.

Against the targets set in the audit:

| Target | Before | After | |
| --- | ---: | ---: | --- |
| Mobile performance 90+ | 32 to 55 | 52 to 78 | missed |
| Mobile LCP under 2.5 s | 9.4 to 84.6 s | 2.0 to 11.8 s | missed, except the checkout |
| Home page under 1.5 MB | 18.8 MB | 2.0 MB | close |
| Checkout about 10 fields, guest | 27, account | 9, guest | met |
| Accessibility 95+ and no axe violations | 88 to 97, 18 to 72 | 99 to 100, 0 | met |
| SEO 90+ | 50 to 58 | 100 (cart and checkout 58 to 61, on purpose) | met |

The two missed targets are both about bandwidth on a simulated slow phone: about 500 KB of theme and WooCommerce CSS that no page uses still has to download, and this local server doesn't compress it. The next steps would be removing the unused CSS from the theme's files (a theme-level job that has to be redone after each theme update), and measuring on real hosting with compression.
