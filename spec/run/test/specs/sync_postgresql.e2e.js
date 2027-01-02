const FormPage = require('../pageobjects/FormPage/form_postgresql.page')
const syncTest = require('./form_page_tests/sync')

describe('Form Page with PostgreSQL', () => {
  it('can open four tabs for the same url.', async () => {
    // Collect the window handles instead of the window titles.
    // Titles can be overwritten when the page's own <title> is parsed,
    // so switching by handle is the reliable way.
    await FormPage.open()
    const handle1 = await browser.getWindowHandle()
    await FormPage.open(true)
    const handle2 = await browser.getWindowHandle()
    await FormPage.open(true)
    const handle3 = await browser.getWindowHandle()
    await FormPage.open(true)
    const handle4 = await browser.getWindowHandle()
    global.syncWindowHandles = [handle1, handle2, handle3, handle4]
  })

  syncTest(FormPage, null)
});
