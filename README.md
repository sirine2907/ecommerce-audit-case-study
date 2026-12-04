# ecommerce-audit-case-study

An audit of a slow WooCommerce shop, the fixes, and the before/after results.

**Case study:** [sirine2907.github.io/ecommerce-audit-case-study](https://sirine2907.github.io/ecommerce-audit-case-study/) ([PDF](case-study/fakhar-case-study.pdf))

- [before/](before/): rebuilds the "before" shop (Fakhar, a demo pottery shop, broken on purpose)
- [audit/REPORT.md](audit/REPORT.md): the audit report, findings and fix plan
- [after/](after/): the "after" shop, a copy of the before one with the fixes in [after/fixes/](after/fixes/) applied in order
- [audit/RESULTS.md](audit/RESULTS.md): what each fix changed, measured
- [audit/scripts/](audit/scripts/): the scripts that measure the site
- [case-study/](case-study/): the case study page and its PDF, built with `audit/scripts/case-study.mjs`
- [docs/](docs/): project brief, stack and plan

The before shop's admin login is `admin` / `admin`, on purpose (finding X1). Fix 07 replaces it on the after shop with a new account and a random password, written to `.local/admin-login.txt`, which is not in the repository.
