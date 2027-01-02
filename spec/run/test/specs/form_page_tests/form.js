module.exports = (FormPage) => {
  const waitCondition = {timeout: 15000, interval: 300}

  describe('Form Page with Detail Area', () => {
    // Refreshing the page while INTER-Mediator's task queue is not empty
    // triggers the beforeunload dialog and blocks the browser session.
    const refreshSafely = async () => {
      await FormPage.waitForTasksFinished()
      await FormPage.removeBeforeUnloadHandler()
      await browser.refresh()
      await FormPage.navigatorUpdateButton.waitForClickable({timeout: 15000})
    }

    const waitForRowCount = async (count) => {
      await browser.waitUntil(async () => {
        try {
          return (await FormPage.rowContact.length) === count
        } catch (e) {
          return false
        }
      }, {...waitCondition, timeoutMsg: `contact row count did not become ${count}`})
    }

    // Clicking the update button re-reads the data asynchronously.
    // Field edits have to be committed before that, otherwise the
    // re-read can overwrite or lose the pending change.
    const updateAndWait = async () => {
      await FormPage.navigatorUpdateButton.waitForClickable({timeout: 15000})
      await FormPage.navigatorUpdateButton.click()
    }

    it('1-can edit the first record.', async () => {
      await updateAndWait()
      await browser.waitUntil(async () => {
        try {
          return (await FormPage.fieldPersonId.getText()) === "1"
        } catch (e) {
          return false
        }
      }, {...waitCondition, timeoutMsg: 'person id did not become 1'})

      await FormPage.fieldPersonCategory.waitForClickable({timeout: 15000})
      await FormPage.fieldPersonCategory.selectByVisibleText('Family')
      await FormPage.fieldPersonCheck.waitForClickable({timeout: 15000})
      await FormPage.fieldPersonCheck.click()
      await FormPage.fieldPersonName.setValue("edit1")
      await FormPage.fieldPersonLocations[0].waitForClickable({timeout: 15000})
      await FormPage.fieldPersonLocations[0].click()
      await FormPage.fieldPersonMemo.setValue("first\nsecond\nthird")
      // Commit the last edited field so the change is saved.
      await browser.keys('Tab')
      await FormPage.waitForTasksFinished()
    });
    it('2-can store the edited data on the first record.', async () => {
      await updateAndWait()

      await expect(FormPage.fieldPersonId).toHaveText("1")
      await expect(FormPage.fieldPersonCategory).toHaveValue("101")
      await expect(FormPage.fieldPersonCategory).toHaveText("Family\nClassMate\nCollegue")
      await expect(FormPage.fieldPersonCheck).toBeSelected()
      await expect(FormPage.fieldPersonName).toHaveValue("edit1")
      await expect(FormPage.fieldPersonMail).toHaveValue("msyk@msyk.net")
      await expect(FormPage.fieldPersonLocations[0]).toBeSelected()
      await expect(FormPage.fieldPersonLocations[1]).not.toBeSelected()
      await expect(FormPage.fieldPersonLocations[2]).not.toBeSelected()
      await expect(FormPage.fieldPersonLocations[3]).not.toBeSelected()
      await expect(FormPage.fieldPersonMemo).toHaveValue("first\nsecond\nthird")
    });
    it('3-detail area expanded with multi-record', async () => {
      await updateAndWait()
      await waitForRowCount(3)

      await expect(FormPage.contactTable).toExist() // check the detailed Contact table
      const rows = await FormPage.rowContact
      await expect(rows[0]).toExist() // There has three lines
      await expect(rows[1]).toExist()
      await expect(rows[2]).toExist()
      await expect(rows).toBeElementsArrayOfSize(3)

      await expect(FormPage.rowContactDateTime[0]).toHaveValue('2009-12-01T15:23')
      await expect(FormPage.rowContactSummary[0]).toHaveValue('Telephone')
      await expect(FormPage.rowContactImportant[0]).not.toBeSelected()
      await expect(FormPage.rowContactWay[0]).toHaveValue('4')
      await expect(FormPage.rowContactKind[0]).toHaveValue('4')
      await expect(FormPage.rowContactDescription[0]).toHaveValue('')

      await expect(FormPage.rowContactDateTime[1]).toHaveValue('2009-12-02T15:23')
      await expect(FormPage.rowContactSummary[1]).toHaveValue('Meeting')
      await expect(FormPage.rowContactImportant[1]).toBeSelected()
      await expect(FormPage.rowContactWay[1]).toHaveValue('4')
      await expect(FormPage.rowContactKind[1]).toHaveValue('7')
      await expect(FormPage.rowContactDescription[1]).toHaveValue('')

      await expect(FormPage.rowContactDateTime[2]).toHaveValue('2009-12-03T15:23')
      await expect(FormPage.rowContactSummary[2]).toHaveValue('Mail')
      await expect(FormPage.rowContactImportant[2]).not.toBeSelected()
      await expect(FormPage.rowContactWay[2]).toHaveValue('5')
      await expect(FormPage.rowContactKind[2]).toHaveValue('8')
      await expect(FormPage.rowContactDescription[2]).toHaveValue('')
    });
    it('4-works two popup menus that are depending with relationship.', async () => {
      await FormPage.navigatorMoveButtonFirst.waitForClickable({timeout: 15000})
      await FormPage.navigatorMoveButtonFirst.click() // Move to first record
      await browser.waitUntil(async () => {
        try {
          return (await FormPage.fieldPersonId.getText()) === "1"
        } catch (e) {
          return false
        }
      }, {...waitCondition, timeoutMsg: 'person id did not become 1'})
      await refreshSafely()
      await waitForRowCount(3)

      await expect(FormPage.rowContact[0]).toExist()
      await expect(FormPage.rowContactWay[0]).toHaveText("Direct\nIndirect\nOthers")
      await expect(FormPage.rowContactKind[0]).toHaveText("Talk\nMeet\nMeeting")

      await FormPage.rowContactWay[0].selectByIndex(1)
      await expect(FormPage.rowContactWay[0]).toHaveValue('5')
      if (process.platform === 'darwin') {
        await expect(FormPage.rowContactKind[0]).toHaveText("電話\n手紙\n電子メール\nSee on Chat\nTwitter")
      } else {
        await expect(FormPage.rowContactKind[0]).toHaveText("Telephone\nPaper Mail\nElectronic Mail\nSee on Chat\nTwitter")
      }
      await expect(FormPage.rowContactKind[0]).toHaveValue('')
      await FormPage.rowContactKind[0].selectByIndex(1)
      await expect(FormPage.rowContactKind[0]).toHaveValue('8')

      await FormPage.rowContactWay[0].selectByIndex(2)
      await expect(FormPage.rowContactWay[0]).toHaveValue('6')
      await expect(FormPage.rowContactKind[0]).toHaveText("See on Web\nTwitter\nConference")
      await expect(FormPage.rowContactKind[0]).toHaveValue('')
      await FormPage.rowContactKind[0].selectByIndex(1)
      await expect(FormPage.rowContactKind[0]).toHaveValue('12')

      await expect(FormPage.rowContact[1]).toExist()
      await FormPage.rowContactWay[1].selectByIndex(2)
      await expect(FormPage.rowContactWay[1]).toHaveValue('6')
      await expect(FormPage.rowContactKind[1]).toHaveText("See on Web\nTwitter\nConference")
      await expect(FormPage.rowContactKind[1]).toHaveValue('')
      await FormPage.rowContactKind[1].selectByIndex(2)
      await expect(FormPage.rowContactKind[1]).toHaveValue('13')
      await FormPage.waitForTasksFinished()
    });
    it('5-can insert a row into detail area.', async () => {
      await refreshSafely()
      await waitForRowCount(3)
      await FormPage.contactTableInsertButton.waitForClickable({timeout: 15000})
      await expect(FormPage.contactTableInsertButton).toExist()
      await FormPage.contactTableInsertButton.click()
      await waitForRowCount(4)

      const rows = await FormPage.rowContact
      await expect(rows[0]).toExist()
      await expect(rows[1]).toExist()
      await expect(rows[2]).toExist()
      await expect(rows[3]).toExist()
      await expect(rows).toBeElementsArrayOfSize(4)
      await expect(FormPage.rowContactSummary[3]).toHaveValue('')
    })
    it('6-can delete a row in detail area.', async () => {
      await refreshSafely()
      await waitForRowCount(4)
      await FormPage.rowContactDeleteButton[1].waitForClickable({timeout: 15000})
      await FormPage.rowContactDeleteButton[1].click()
      // The confirmation dialog is accepted automatically because the
      // configuration sets unhandledPromptBehavior to 'accept'.
      await waitForRowCount(3)

      const rows = await FormPage.rowContact
      await expect(rows[0]).toExist() // There has three lines
      await expect(rows[1]).toExist()
      await expect(rows[2]).toExist()
      await expect(rows).toBeElementsArrayOfSize(3)
    })
    it('7-can copy a row in detail area.', async () => {
      await refreshSafely()
      await waitForRowCount(3)
      const value = await FormPage.rowContactSummary[1].getValue()
      await expect(FormPage.contactTableInsertButton).toExist()
      await FormPage.rowContactCopyButton[1].waitForClickable({timeout: 15000})
      await FormPage.rowContactCopyButton[1].click()
      await waitForRowCount(4)

      const rows = await FormPage.rowContact
      await expect(rows[0]).toExist()
      await expect(rows[1]).toExist()
      await expect(rows[2]).toExist()
      await expect(rows[3]).toExist()
      await expect(rows).toBeElementsArrayOfSize(4)
      await expect(FormPage.rowContactSummary[3]).toHaveValue(value)
    })
  })
}
