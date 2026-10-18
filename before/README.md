# The "before" site

Fakhar is a demo pottery shop from Nabeul. The brand, products and contact details are made up.

This folder rebuilds the shop **as it was before the audit**: set up the way many small shops end up after a few years of adding things one at a time. It is broken on purpose, so the audit has real problems to find and the fixes can be measured.

| File | What it does |
| --- | --- |
| `setup.sh` | Installs WordPress in French, the OceanWP theme and the plugins, then runs the seed |
| `plugins.txt` | The 11 plugins, some kept on older versions |
| `seed.php` | Settings, products, pages, menu and the Elementor home page |
| `mu-plugins/fakhar-snippets.php` | Code pasted from tutorials over time |
| `photos.json` | The product photos (Wikimedia Commons) with their authors and licences |

## What was set up badly, and why it is realistic

- **Photos uploaded straight from the camera**: originals of 3 to 11 MB, and snippets that turn off WordPress's own image resizing, responsive sizes and lazy loading.
- **A page builder home page**: a full-screen photo slider, icon boxes and a full-size photo gallery, plus an add-on pack for the builder.
- **Plugins for everything**: wishlist, quick view, filters, WhatsApp button, cookie banner, Font Awesome, a contact form plugin. Four are not up to date.
- **jQuery loaded a second time** from a CDN in the `<head>`, for a date picker.
- **A long checkout**: an account is required (username and password), and the checkout asks for company, a second address line, e-mail twice, birthday and title, and how you heard about the shop. A second address form is open by default, and the country list has every country in the world.
- **Design choices that hurt accessibility**: a pale pink accent colour on white, light grey body text, and focus outlines removed "because they look ugly".
- **SEO left unfinished**: search engines blocked since the site was being built, no meta descriptions, five products with the same name, a menu link to a deleted page and a footer link to an unpublished page.

## Run it

Needs PHP 8.2+, MySQL or MariaDB, curl and Node.js.

```bash
bash before/setup.sh
cd .local/wp && php ../wp-cli.phar server --host=127.0.0.1 --port=8082
```

Admin: http://localhost:8082/wp-admin (admin / admin, another thing the audit flags).

## Photo credits

All product photos come from Wikimedia Commons; each file's author, licence and source page is listed in `photos.json`. Several show historical tiles photographed in museums; they are used here only as stand-ins for product photos.
