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
