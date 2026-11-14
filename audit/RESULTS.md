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
