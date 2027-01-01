# INTER-Mediator End-To-End Test with WebdriverIO

Installation and starting tests are below. The last command can the end-to-end test with WebdriverIO.
```
cd spec/run
pnpm ci
pnpm run seed-drivers
npx wdio run wdio.conf.js
```
After setup with the command ```pnpm install --frozen-lockfile```, you can test with this command on the root of this repository:
```
composer wdio-test
```

Also refer to the GitHub Action at /.github/workflows/php.yml.

The samples/E2E-Test directory has the target pages for these tests.

## Database initialization rule

All test suites assume a freshly initialized database. Before running any
end-to-end test suite, reset the sample databases with:

```
cd dist-docs
bash ./sample_schema_all_apply.sh
```

Do not run the reset concurrently with a test run. Tests modify the sample
data and do not restore it, so repeating a suite without resetting the
database is expected to fail.

The multi-worker built-in server (`PHP_CLI_SERVER_WORKERS=10 php -S
localhost:9100`) is recommended for local runs because the single-threaded
server serializes concurrent requests and slows the parallel suites. The
form/auth/editing configurations read the target URL from the `IM_BASEURL`
environment variable, e.g.:

```
IM_BASEURL=http://localhost:9100/ npx wdio run wdio-form-chrome.conf.js
```

## macOS with ESET / endpoint protection

ESET Cyber Security's real-time and web protection interrupts WebdriverIO's
automatic driver downloads (the wdio download process is killed right before the
driver binary is written, leaving a truncated cache without the executable).
A plain `curl` download is not blocked, so run the seeding helper to fetch the
driver binaries and place them in the cache paths wdio checks. wdio then skips
its own (blocked) downloads:

```
pnpm run seed-drivers            # chromedriver + geckodriver + edgedriver (installed browsers)
pnpm run seed-drivers chrome     # only a specific driver (chrome | firefox | edge)
```

It seeds only the drivers for browsers that are actually installed, and skips any
that are already present. `pnpm run wdio` and `composer wdio-test` run it
automatically (the default `wdio.conf.js` uses Chrome, Firefox and Edge). For the
direct `npx wdio <config>` commands below, run `pnpm run seed-drivers` once first.

## Other commands

Just run a test with Google Chrome.

```
pnpm exec wdio wdio-auth-chrome.conf.js 
```

There are a lot of test settings.

```
pnpm exec wdio wdio-auth-chrome.conf.js 
pnpm exec wdio wdio-auth-firefox.conf.js 
pnpm exec wdio wdio-auth-edge.conf.js 
pnpm exec wdio wdio-editing-chrome.conf.js 
pnpm exec wdio wdio-editing-edge.conf.js 
pnpm exec wdio wdio-editing-firefox.conf.js 
pnpm exec wdio wdio-form-chrome.conf.js 
pnpm exec wdio wdio-form-edge.conf.js 
pnpm exec wdio wdio-form-firefox.conf.js 
pnpm exec wdio wdio-form-md-chrome.conf.jp
pnpm exec wdio wdio-form-md-edge.conf.jp
pnpm exec wdio wdio-form-md-firefox.conf.jp
pnpm exec wdio wdio-sync-firefox.conf.js
pnpm exec wdio wdio-sync-edge.conf.js
pnpm exec wdio wdio-sync-chrome.conf.js
pnpm exec wdio wdio-search-firefox.conf.js
pnpm exec wdio wdio-search-edge.conf.js
pnpm exec wdio wdio-search-chrome.conf.js
```

Some tests aren't adapted to the latest webdriver.io. These tests are stored in run_v8 directory.

```
cd /spec/run_v8
```

Just run the test with Safari. This test works on the /spec/run-safari directory.

```
cd /spec/run-safari
pnpm exec wdio-safari.conf.js 
```

