# End-to-end tests (Playwright)

Browser-driven E2E tests for the demo app, built on
[`playwright-php/playwright-symfony`](https://github.com/playwright-php/playwright-symfony)
(Simon André). They drive a **real Chromium** while routing its HTTP requests
through the Symfony kernel **in the same PHP process** — no separate web server.

## Running

```bash
tests/E2E/bin/e2e.sh                        # whole suite
tests/E2E/bin/e2e.sh --filter testShowPage  # a subset
```

The script builds a dedicated container, installs the Playwright browsers,
provisions a fresh `app_e2e` database, compiles assets, and runs the suite via
`phpunit.e2e.xml`. Override targets with `E2E_NETWORK` / `E2E_DB_HOST` /
`E2E_DB_NAME` if your Postgres lives elsewhere.

Tests are **skipped unless `PLAYWRIGHT_E2E=1`** (forced by `phpunit.e2e.xml`), so
they never run as part of the normal `phpunit.xml.dist` suite.

## Why a dedicated container

Playwright ships glibc browser binaries and does not support the app's Alpine
(musl) image. `tests/E2E/docker/Dockerfile` is a Debian image with PHP 8.3
(+ `intl`, `pdo_pgsql`, `zip`, `gd`), Node 20, and Composer.

## How it fits together (a few non-obvious pieces)

- **Auth.** `PlaywrightTestCase::authenticate()` only sets an `AUTH` cookie; the
  app must interpret it. `App\Security\E2ECookieAuthenticator` (registered on the
  main firewall **in the test env only**) reads that cookie and logs the user in
  on every request, so a single `visit()` lands on an authenticated page.
- **Debug off.** The kernel boots with `debug=false`
  (`AdminE2ETestCase::createKernel`) so compiled assets are served.
- **Tailwind asset.** `asset-map:compile` does not emit the tailwind virtual
  asset that `@import "tailwindcss"` resolves to; the runner copies the built CSS
  to `public/assets/styles/tailwindcss` so the browser's request resolves.
- **`catch=false`.** The client hands kernel exceptions straight to the test, so
  anonymous hits on protected routes *throw* instead of redirecting — tests
  authenticate first rather than asserting on a login redirect.
- **Live/Turbo timing.** The list search is a LiveComponent (`data-model`) and
  save buttons are gated by a `dirty-form` Stimulus controller; tests wait for
  `networkidle` before interacting and drive server-side filtering via the query
  string where a deterministic assertion is needed.

## Coverage

`AdminE2ETestCase` provides the fixtures (`createUser`, `loginAs`,
`createProduct`, `createCategory`, `createOrder`) and per-class schema reset.

| File | What it covers |
| --- | --- |
| `AuthenticationTest` | public login page, authenticated dashboard access |
| `DashboardTest` | resource navigation, reaching a resource list |
| `ProductListTest` | list rendering, search filtering, sorting |
| `ProductCrudTest` | show page, create + edit through the real forms |
| `ActionTooltipTest` | row-action and action-group tooltips render the translated `title` (BKL-273) |
| `LocalizationTest` | locale switcher applies French |
| `ResourceCoverageTest` | product / order / category / tag / article lists render |
