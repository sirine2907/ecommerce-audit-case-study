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
