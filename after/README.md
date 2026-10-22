# The "after" site

The same Fakhar shop with the audit's fixes applied. It is built as a copy of the before site, so both can run side by side (before on port 8082, after on 8083) and be measured with the same scripts.

| File | What it does |
| --- | --- |
| `setup.sh` | Copies the before site and its database, moves it to port 8083, then applies the fixes |
| `mu-plugins/fakhar-snippets.php` | The shop's snippets file, cleaned up one fix at a time |
| `fixes/` | One script per fix, run in order |

Each fix is its own commit, so the history shows what changed and why. The finding numbers (P1, C2, ...) refer to the [audit report](../audit/REPORT.md).

## Run it

Build the before site first, then:

```bash
bash after/setup.sh
cd .local/wp-after && php ../wp-cli.phar server --host=127.0.0.1 --port=8083
```

Measure it with the audit scripts:

```bash
cd audit && SITE=http://localhost:8083 LABEL=after node scripts/lighthouse.mjs
```
