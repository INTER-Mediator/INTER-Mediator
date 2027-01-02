exports.config = {
  //
  // ====================
  // Runner Configuration
  // ====================
  //
  //
  // ==================
  // Specify Test Files
  // ==================
  // Define which test specs should run. The pattern is relative to the directory
  // from which `wdio` was called.
  //
  // The specs are defined as an array of spec files (optionally using wildcards
  // that will be expanded). The test for each spec file will be run in a separate
  // worker process. To have a group of spec files run in the same worker
  //  process, enclose them in an array within the spec array.
  //
  // If you are calling `wdio` from an NPM script (see https://docs.npmjs.com/cli/run-script),
  // then the current working directory is where your `package.json` resides, so `wdio`
  // will be called from there.
  //
  specs: ['./test/specs/editing_page_mysql.e2e.js', './test/specs/editing_page_postgresql.e2e.js', './test/specs/editing_page_sqlite.e2e.js',], // Patterns to exclude.
  exclude: [], //
  // ============
  // Capabilities
  // ============
  // Define your capabilities here. WebdriverIO can run multiple capabilities at the same
  // time. Depending on the number of capabilities, WebdriverIO launches several test
  // sessions. Within your capabilities, you can overwrite the spec and exclude options
  // to group-specific specs to a specific capability.
  //
  // First, you can define how many instances should be started at the same time. Let's
  // say you have 3 different capabilities (Chrome, Firefox, and Safari) and you have
  // set maxInstances to 1; wdio will spawn 3 processes. Therefore, if you have 10 spec
  // files, and you set maxInstances to 10, all spec files will get tested at the same time
  // and 30 processes will get spawned. The property handles how many capabilities
  // from the same test should run tests.
  //
  maxInstances: 3, //
  // Headless Chrome needs no Xvfb; xvfb-run on Ubuntu 26.04 breaks the worker IPC (webdriverio#15685)
  autoXvfb: false,
  // If you have trouble getting all important capabilities together, check out the
  // Sauce Labs platform configurator - a great tool to configure your abilities:
  // https://saucelabs.com/platform/platform-configurator
  //
  capabilities: [{

    // maxInstances can get overwritten per capability. So if you have an in-house Selenium
    // grid with only 5 firefox instances available, you can make sure that not more than
    // 5 instances get started at a time.
    maxInstances: 3, //
    browserName: 'chrome',
    'wdio:enforceWebDriverClassic': true,
    unhandledPromptBehavior: 'accept',
    acceptInsecureCerts: true,
    'goog:chromeOptions': {
      args: ['--headless', '--disable-gpu', '--disable-dev-shm-usage', '--no-sandbox', '--window-size=1280,800'],
    }
  }
    // If outputDir is provided, WebdriverIO can capture driver session logs
    // it is possible to configure which logTypes to include/exclude.
    // excludeDriverLogs: ['*'], // pass '*' to exclude all driver session logs
    // excludeDriverLogs: ['bugreport', 'server'],
  ], //
// ===================
// Test Configurations
// ===================
// Define all options that are relevant for the WebdriverIO instance here
//
// Level of logging verbosity: trace | debug | info | warn | error | silent
  logLevel: 'error', //
  // Set specific log levels per logger
  // loggers:
  // - webdriver, webdriverio
  // - @wdio/browserstack-service, @wdio/devtools-service, @wdio/sauce-service
  // - @wdio/mocha-framework, @wdio/jasmine-framework
  // - @wdio/local-runner
  // - @wdio/sumologic-reporter
  // - @wdio/cli, @wdio/config, @wdio/utils
  // Level of logging verbosity: trace | debug | info | warn | error | silent
  // logLevels: {
  //     webdriver: 'info',
  //     '@wdio/appium-service': 'info'
  // },
  //
  // If you only want to run your tests until a specific amount of tests has failed use
  // bail (default is 0 - don't bail, run all tests).
  bail: 0, //
  // Set a base URL to shorten url command calls. If your `url` parameter starts
  // with `/`, the base url gets prepended, not including the path portion of your baseUrl.
  // If your `url` parameter starts without a scheme or `/` (like `some/path`), the base url
  // gets prepended directly.
  baseUrl: process.env.IM_BASEURL || 'http://localhost:9000/', //
  // Default timeout for all waitFor* commands.
  waitforTimeout: 5000, //
  // Default timeout in milliseconds for request
  // if browser driver or grid doesn't send a response
  connectionRetryTimeout: 120000, //
  // Default request retries count
  connectionRetryCount: 3, //
  // Test runner services
  //  take over a specific job you don't want to take care of. They enhance
  // your test setup with almost no effort. Unlike plugins, they don't add new
  // commands. Instead, they hook themselves up into the test process.
  //  Services: ['chromedriver'],

  // Framework you want to run your specs with.
  // The following are supported: Mocha, Jasmine, and Cucumber
  // see also: https://webdriver.io/docs/frameworks
  //
  // Make sure you have the wdio adapter package for the specific framework installed
  // before running any tests.
  framework: 'mocha', //
  // The number of times to retry the entire specfile when it fails as a whole
  specFileRetries: 1, //
  // Delay in seconds between the spec file retry attempts
  // specFileRetriesDelay: 0,
  //
  // Whether or not retried specfiles should be retried immediately or deferred to the end of the queue
  // specFileRetriesDeferred: false,
  //
  // Test reporter for stdout.
  // The only one supported by default is 'dot'
  // see also: https://webdriver.io/docs/dot-reporter
  reporters: ['spec'],


  //
  // Options to be passed to Mocha.
  // See the full list at http://mochajs.org/
  mochaOpts: {
    ui: 'bdd', timeout: 90000, retries: 2
  },

  before: async function () {
    browser.addCommand('clickStable', async function (options = {}) {
      const timeout = options.timeout || 20000
      const retries = options.retries || 3
      let lastError

      // The navigator update button reloads the page by location.reload(),
      // and the beforeunload handler of INTER-Mediator opens the leave-site
      // confirmation if any task remains in the queue. chromedriver can not
      // handle the beforeunload dialog at all, so the handler is removed
      // before clicking as a safety net.
      await browser.execute(() => {
        if (typeof INTERMediatorLib !== 'undefined' && INTERMediatorLib.eventInfos) {
          INTERMediatorLib.eventInfos.forEach((info) => {
            if (info.event === 'beforeunload') {
              info.node.removeEventListener(info.event, info.function)
            }
          })
        }
      }).catch(() => {
      })

      for (let i = 0; i < retries; i++) {
        try {
          await this.waitForExist({timeout})
          await this.scrollIntoView()
          await this.waitForDisplayed({timeout})
          await this.waitForClickable({timeout})
          await this.click()
          return
        } catch (e) {
          lastError = e
          await browser.pause(200)
        }
      }
      throw lastError
    }, { attachToElement: true })
  },

  afterTest: async function (test, context, {error}) {
    if (!error) {
      return
    }
    const fs = require('node:fs')
    const path = require('node:path')
    const outDir = path.resolve(process.cwd(), 'artifacts')
    fs.mkdirSync(outDir, {recursive: true})

    try {
      const safeName = `${test.parent}-${test.title}`.replace(/[^a-zA-Z0-9._-]+/g, '_')
      await browser.saveScreenshot(path.join(outDir, `${safeName}.png`))
      const html = await browser.getPageSource()
      fs.writeFileSync(path.join(outDir, `${safeName}.html`), html)
    } catch (e) {
      // The beforeunload dialog can block the screenshot, and it is just
      // a diagnostic artifact, so the hook error should not fail tests.
      console.log('afterTest artifact capture failed: ' + e.message)
    }
  }, //
// =====
// Hooks
// =====
// WebdriverIO provides several hooks you can use to interfere with the test process to enhance
// it and to build services around it. You can either apply a single function or an array of
// methods to it. If one of them returns with a promise, WebdriverIO will wait until that promise got
// resolved to continue.
  /**
   * Gets executed once before all workers get launched.
   * @param {Object} config wdio configuration object
   * @param {Array.<Object>} capabilities list of capability details
   */
// onPrepare: function (config, capabilities) {
// },
  /**
   * Gets executed before a worker process is spawned and can be used to initialize specific service
   * for that worker as well as modify runtime environments in an async fashion.
   * @param  {String} cid      capability id (e.g., 0-0)
   * @param  {[type]} caps     object containing capabilities for session that will be spawn in the worker
   * @param  {[type]} specs    specs to be run in the worker process
   * @param  {[type]} args     object that will be merged with the main configuration once worker is initialised
   * @param  {[type]} execArgv list of string arguments passed to the worker process
   */
// onWorkerStart: function (cid, caps, specs, args, execArgv) {
// },
  /**
   * Gets executed just after a worker process has exited.
   * @param  {String} cid      capability id (e.g., 0-0)
   * @param  {Number} exitCode 0 - success, 1 - fail
   * @param  {[type]} specs    specs to be run in the worker process
   * @param  {Number} retries  number of retries used
   */
// onWorkerEnd: function (cid, exitCode, specs, retries) {
// },
  /**
   * Gets executed just before initializing the webdriver session and test framework. It allows you
   * to manipulate configurations depending on the capability or spec.
   * @param {Object} config wdio configuration object
   * @param {Array.<Object>} capabilities list of capabilities details
   * @param {Array.<String>} specs List of spec file paths that are to be run
   * @param {String} cid worker id (e.g., 0-0)
   */
// beforeSession: function (config, capabilities, specs, cid) {
// },
  /**
   * Gets executed before test execution begins.
   * At this point, you can access to all global variables like `browser`.
   * It is the perfect place to define custom commands.
   * @param {Array.<Object>} capabilities list of capabilities details
   * @param {Array.<String>} specs        List of spec file paths that are to be run
   * @param {Object}         browser      instance of created browser/device session
   */
// before: function (capabilities, specs) {
// },
  /**
   * Runs before a WebdriverIO command gets executed.
   * @param {String} commandName hook command name
   * @param {Array} args arguments that command would receive
   */
// beforeCommand: function (commandName, args) {
// },
  /**
   * Hook that gets executed before the suite starts
   * @param {Object} suite suite details
   */
// beforeSuite: function (suite) {
// },
  /**
   * Function to be executed before a test (in Mocha/Jasmine) starts.
   */
// beforeTest: function (test, context) {
// },
  /**
   * Hook that gets executed _before_ a hook within the suite starts (e.g., runs before calling
   * beforeEach in Mocha)
   */
// beforeHook: function (test, context) {
// },
  /**
   * Hook that gets executed _after_ a hook within the suite starts (e.g., runs after calling
   * afterEach in Mocha)
   */
// afterHook: function (test, context, { error, result, duration, passed, retries }) {
// },
  /**
   * Function to be executed after a test (in Mocha/Jasmine only)
   * @param {Object}  test             test object
   * @param {Object}  context          scope object the test was executed with
   * @param {Error}   result.error     error object in case the test fails, otherwise `undefined`
   * @param {Any}     result.result    return object of test function
   * @param {Number}  result.duration  duration of test
   * @param {Boolean} result.passed    true if test has passed, otherwise false
   * @param {Object}  result.retries   informations to spec related retries, e.g. `{ attempts: 0, limit: 0 }`
   */
// afterTest: function(test, context, { error, result, duration, passed, retries }) {
// },


  /**
   * Hook that gets executed after the suite has ended
   * @param {Object} suite suite details
   */
// afterSuite: function (suite) {
// },
  /**
   * Runs after a WebdriverIO command gets executed
   * @param {String} commandName hook command name
   * @param {Array} args arguments that command would receive
   * @param {Number} result 0 - command success, 1 - command error
   * @param {Object} error error object if any
   */
// afterCommand: function (commandName, args, result, error) {
// },
  /**
   * Gets executed after all tests are done. You still have access to all global variables from
   * the test.
   * @param {Number} result 0 - test pass, 1 - test fail
   * @param {Array.<Object>} capabilities list of capabilities details
   * @param {Array.<String>} specs List of spec file paths that ran
   */
// after: function (result, capabilities, specs) {
// },
  /**
   * Gets executed right after terminating the webdriver session.
   * @param {Object} config wdio configuration object
   * @param {Array.<Object>} capabilities list of capabilities details
   * @param {Array.<String>} specs List of spec file paths that ran
   */
// afterSession: function (config, capabilities, specs) {
// },
  /**
   * Gets executed after all workers got shut down and the process is about to exit. An error
   * thrown in the onComplete hook will result in the test run failing.
   * @param {Object} exitCode 0 - success, 1 - fail
   * @param {Object} config wdio configuration object
   * @param {Array.<Object>} capabilities list of capabilities details
   * @param {<Object>} results object containing test results
   */
// onComplete: function(exitCode, config, capabilities, results) {
// },
  /**
   * Gets executed when a refresh happens.
   * @param {String} oldSessionId session ID of the old session
   * @param {String} newSessionId session ID of the new session
   */
// onReload: function(oldSessionId, newSessionId) {
// }
}
