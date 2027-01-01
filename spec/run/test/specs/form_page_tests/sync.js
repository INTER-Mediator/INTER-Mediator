module.exports = (FormPage, windowList) => {
  const waitCondition = {timeout: 20000, interval: 250}

  // The windows are identified by their handles, which are collected
  // when the tabs are opened. Titles are unreliable because the page's
  // own <title> can overwrite the title set from the test.
  const windows = () => windowList || global.syncWindowHandles

  const switchTo = async (index) => {
    await browser.switchWindow(windows()[index])
  }

  // Wait until the person id field shows the id.
  const waitForPersonId = async (id, timeout) => {
    const condition = timeout ? {...waitCondition, timeout} : waitCondition
    await browser.waitUntil(async () => {
      try {
        return (await FormPage.fieldPersonId.getText()) === id
      } catch (e) {
        return false
      }
    }, {...condition, timeoutMsg: `person id did not become '${id}'`})
  }

  // Click the navigator's next button and wait for the record with the id.
  // The click can be swallowed when INTER-Mediator rebuilds the navigator
  // asynchronously, so retry the whole click+wait sequence a few times.
  const moveToNextRecord = async (expectedId) => {
    for (let attempt = 0; attempt < 4; attempt++) {
      try {
        await waitForPersonId(expectedId, 2000)
        return
      } catch (e) {
        // Not on the target record yet, so click the next button below.
      }
      try {
        const nextButton = await FormPage.navigatorMoveButtonNext
        await nextButton.waitForClickable({timeout: 5000})
        await nextButton.click()
      } catch (e) {
        // The button may be rebuilt asynchronously, retry in the next loop.
      }
    }
    await waitForPersonId(expectedId)
  }

  // Set the name field and commit the edit by moving the focus out.
  // Without a commit, INTER-Mediator does not save the value and
  // synchronization never happens.
  const setPersonName = async (value) => {
    const field = await FormPage.fieldPersonName
    await field.waitForEnabled()
    await field.setValue(value)
    await browser.keys('Tab')
    await browser.waitUntil(async () => {
      try {
        return (await field.getValue()) === value
      } catch (e) {
        return false
      }
    }, {...waitCondition, timeoutMsg: 'person name field did not accept the value'})
  }

  describe('Form Page', () => {
    it('1-show on different pages to a record.', async () => {
      await switchTo(0)
      await waitForPersonId("1")
      await expect(FormPage.fieldPersonId).toHaveText("1")
      await FormPage.navigator.waitForExist()

      await switchTo(1)
      await waitForPersonId("1")
      await FormPage.navigator.waitForExist()
      await FormPage.navigatorUpdateButton.waitForClickable()
      await moveToNextRecord("2")
      await expect(FormPage.fieldPersonId).toHaveText("2")

      await switchTo(2)
      await waitForPersonId("1")
      await FormPage.navigator.waitForExist()
      await FormPage.navigatorUpdateButton.waitForClickable()
      // Move twice to show the record 3.
      await moveToNextRecord("3")
      await expect(FormPage.fieldPersonId).toHaveText("3")

      await switchTo(3)
      await waitForPersonId("1")
      await FormPage.navigator.waitForExist()
      await FormPage.navigatorUpdateButton.waitForClickable()
      // This window pairs with windows()[1], so move to the record 2.
      await moveToNextRecord("2")
      await expect(FormPage.fieldPersonId).toHaveText("2")
    })
    it('2-can synchronize with the field.', async () => {
      await switchTo(1)
      await expect(FormPage.fieldPersonId).toHaveText("2")
      const value = "Edit" + Math.trunc(Math.random() * 10000)
      await setPersonName(value)

      await switchTo(3)
      await expect(FormPage.fieldPersonId).toHaveText("2")
      // The synchronization propagates asynchronously. The awaited
      // assertion retries until the value arrives from the server.
      await expect(FormPage.fieldPersonName).toHaveValue(value, {wait: 20000})
    })
    it('3-dont synchronize for different records.', async () => {
      await switchTo(2)
      await expect(FormPage.fieldPersonId).toHaveText("3")
      const value = "Other" + Math.trunc(Math.random() * 10000)
      await setPersonName(value)

      await switchTo(1)
      await FormPage.navigator.waitForExist()
      await FormPage.navigatorUpdateButton.waitForClickable()
      await expect(FormPage.fieldPersonId).toHaveText("2")
      // Wait long enough for a synchronization cycle, then confirm
      // the value of the different record is not propagated.
      await browser.pause(4000)
      await expect(FormPage.fieldPersonName).not.toHaveValue(value)
    })
    it('4-can synchronize with creating record.', async () => {
      await switchTo(1)
      await expect(FormPage.fieldPersonId).toHaveText("2")
      const rows = await FormPage.rowContact
      const lineCount = rows.length
      const fieldValue = await FormPage.rowContactSummary[0].getValue()
      const copyButton = await FormPage.rowContactCopyButton[0]
      await copyButton.waitForClickable()
      await copyButton.clickStable()
      await expect(FormPage.rowContact).toBeElementsArrayOfSize(lineCount + 1)

      await switchTo(3)
      await expect(FormPage.fieldPersonId).toHaveText("2")
      // The synchronization propagates asynchronously, so the awaited
      // assertions retry until the copied row appears.
      await expect(FormPage.rowContact).toBeElementsArrayOfSize(lineCount + 1, {wait: 20000})
      await expect(FormPage.rowContactSummary[0]).toHaveValue(fieldValue)
      await expect(FormPage.rowContactSummary[lineCount]).toHaveValue(fieldValue)
    })
    it('5-dont synchronize with creating record for different record.', async () => {
      await switchTo(1)
      await expect(FormPage.fieldPersonId).toHaveText("2")
      // The previous test copied a row on this record, so at least one row
      // exists. Measure the count only after the asynchronous re-rendering
      // settles, because a mid-render empty state gives a wrong count.
      let lineCount = 0
      await browser.waitUntil(async () => {
        const count = (await FormPage.rowContact).length
        if (count === 0) {
          return false
        }
        await browser.pause(500)
        if ((await FormPage.rowContact).length === count) {
          lineCount = count
          return true
        }
        return false
      }, {...waitCondition, timeoutMsg: 'contact rows did not settle before counting'})

      await switchTo(2)
      await expect(FormPage.fieldPersonId).toHaveText("3")
      await FormPage.navigator.waitForExist()
      const copyButton = await FormPage.rowContactCopyButton[0]
      await copyButton.waitForClickable()
      await copyButton.clickStable()

      await switchTo(3)
      await FormPage.navigator.waitForExist()
      await FormPage.navigatorUpdateButton.waitForClickable()
      await expect(FormPage.fieldPersonId).toHaveText("2")
      // Wait long enough for a synchronization cycle, then confirm
      // the row count of the different record does not change.
      await browser.pause(4000)
      await expect(FormPage.rowContact).toBeElementsArrayOfSize(lineCount)
    })
    it('6-can synchronize with deleting record.', async () => {
      await switchTo(1)
      await expect(FormPage.fieldPersonId).toHaveText("2")
      const rows = await FormPage.rowContact
      const lineCount = rows.length

      const deleteButton = await FormPage.rowContactDeleteButton[0]
      await deleteButton.waitForClickable()
      await deleteButton.clickStable()
      // The confirmation dialog is accepted automatically because of the
      // unhandledPromptBehavior capability, so the deletion proceeds here.
      await expect(FormPage.rowContact).toBeElementsArrayOfSize(lineCount - 1)

      await switchTo(3)
      await FormPage.navigator.waitForExist()
      await FormPage.navigatorUpdateButton.waitForClickable()
      await expect(FormPage.fieldPersonId).toHaveText("2")
      // The synchronization propagates asynchronously, so the awaited
      // assertion retries until the row disappears.
      await expect(FormPage.rowContact).toBeElementsArrayOfSize(lineCount - 1, {wait: 20000})
    })
    it('7-dont synchronize with deleting record for different record.', async () => {
      await switchTo(1)
      await expect(FormPage.fieldPersonId).toHaveText("2")
      const rows = await FormPage.rowContact
      const lineCount = rows.length

      await switchTo(2)
      await expect(FormPage.fieldPersonId).toHaveText("3")
      await FormPage.navigator.waitForExist()
      const deleteButton = await FormPage.rowContactDeleteButton[0]
      await deleteButton.waitForClickable()
      await deleteButton.clickStable()
      // The confirmation dialog is accepted automatically because of the
      // unhandledPromptBehavior capability, so the deletion proceeds here.

      await switchTo(3)
      await FormPage.navigator.waitForExist()
      await FormPage.navigatorUpdateButton.waitForClickable()
      await expect(FormPage.fieldPersonId).toHaveText("2")
      // Wait long enough for a synchronization cycle, then confirm
      // the row count of the different record does not change.
      await browser.pause(4000)
      await expect(FormPage.rowContact).toBeElementsArrayOfSize(lineCount)
    })
  })
}
