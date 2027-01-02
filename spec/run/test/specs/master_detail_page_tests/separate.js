module.exports = (separatePage) => {
  const waitCondition = {timeout: 20000, interval: 250}

  // Wait until the master table is populated with 100 rows.
  // If firstPostalCode is given, also wait until the first row shows it,
  // which detects the completion of a page navigation or a re-render.
  const waitForMasterRows = async (firstPostalCode, timeout) => {
    const condition = timeout ? {...waitCondition, timeout} : waitCondition
    await browser.waitUntil(async () => {
      const codes = await separatePage.masterFieldPostalCode
      if (codes.length !== 100) {
        return false
      }
      if (!firstPostalCode) {
        return true
      }
      try {
        return (await codes[0].getText()) === firstPostalCode
      } catch (e) {
        return false
      }
    }, {...condition, timeoutMsg: `Master rows were not ready (first='${firstPostalCode}')`})
  }

  // Click the navigator's next button and wait for the page starting
  // with firstPostalCode. The click can be swallowed when INTER-Mediator
  // rebuilds the navigator buttons asynchronously, so retry the whole
  // click+wait sequence a few times.
  const moveToNextPageAndWait = async (firstPostalCode) => {
    for (let attempt = 0; attempt < 4; attempt++) {
      try {
        await waitForMasterRows(firstPostalCode, 2000)
        return
      } catch (e) {
        // Not on the target page yet, so click the next button below.
      }
      try {
        const nextButton = await separatePage.navigatorMoveButtonNext
        await nextButton.waitForClickable({timeout: 5000})
        await nextButton.click()
      } catch (e) {
        // The button may be rebuilt asynchronously, retry in the next loop.
      }
    }
    await waitForMasterRows(firstPostalCode)
  }

  // Wait until the town field of the row with the postal code shows the value.
  const waitForMasterTownValue = async (postalCode, value) => {
    await browser.waitUntil(async () => {
      const codes = await separatePage.masterFieldPostalCode
      const towns = await separatePage.masterFieldTown
      if (codes.length !== 100 || towns.length !== 100) {
        return false
      }
      try {
        for (let i = 0; i < codes.length; i++) {
          if ((await codes[i].getText()) === postalCode) {
            return (await towns[i].getText()) === value
          }
        }
        return false
      } catch (e) {
        return false
      }
    }, {...waitCondition, timeoutMsg: `masterTown of '${postalCode}' did not become '${value}'`})
  }

  // Find the row index of the postal code in the master table.
  const findMasterRowIndex = async (postalCode) => {
    const codes = await separatePage.masterFieldPostalCode
    for (let i = 0; i < codes.length; i++) {
      if ((await codes[i].getText()) === postalCode) {
        return i
      }
    }
    return -1
  }

  // Open the detail page of the row, set the town value and go back to the master.
  const editTownViaDetail = async (buttonIndex, postalCode, value) => {
    const buttons = await separatePage.masterButtonMoveToDetail
    await buttons[buttonIndex].waitForClickable()
    await buttons[buttonIndex].clickStable()
    await expect(separatePage.detailFieldPostalCode).toHaveValue(postalCode)
    const field = await separatePage.detailFieldTown
    await field.waitForEnabled()
    await field.setValue(value)
    await browser.waitUntil(async () => {
      try {
        return (await field.getValue()) === value
      } catch (e) {
        return false
      }
    }, {...waitCondition, timeoutMsg: 'detail town field did not accept the value'})
    const button = await separatePage.detailButtonMoveToMaster
    await button.waitForClickable()
    await button.clickStable()
    await separatePage.navigator.waitForExist()
  }

  describe('Master-Detail Page', () => {
    it('1-can show the Master area, and disappear the Detail area.', async () => {
      await expect(separatePage.navigator).toExist()
      await expect(separatePage.masterTable).toExist()
      await expect(separatePage.detailTable).not.toExist()
    });
    it('2-can show the data from database.', async () => {
      await waitForMasterRows('1000000')
      expect(await separatePage.masterFieldPostalCode.length).toBe(100)
      expect(await separatePage.masterFieldPref.length).toBe(100)
      expect(await separatePage.masterFieldCity.length).toBe(100)
      expect(await separatePage.masterFieldTown.length).toBe(100)
      await expect(await separatePage.masterFieldPostalCode[0]).toHaveText('1000000')
      await expect(await separatePage.masterFieldPref[0]).toHaveText('東京都')
      await expect(await separatePage.masterFieldCity[0]).toHaveText('千代田区')
      await expect(await separatePage.masterFieldTown[0]).toHaveText('以下に掲載がない場合')
      await expect(await separatePage.masterFieldPostalCode[1]).toHaveText('1000001')
      await expect(await separatePage.masterFieldPref[1]).toHaveText('東京都')
      await expect(await separatePage.masterFieldCity[1]).toHaveText('千代田区')
      await expect(await separatePage.masterFieldTown[1]).toHaveText('千代田')
      await expect(await separatePage.masterFieldPostalCode[2]).toHaveText('1000002')
      await expect(await separatePage.masterFieldPref[2]).toHaveText('東京都')
      await expect(await separatePage.masterFieldCity[2]).toHaveText('千代田区')
      await expect(await separatePage.masterFieldTown[2]).toHaveText('皇居外苑')
      await expect(await separatePage.masterFieldPostalCode[3]).toHaveText('1000003')
      await expect(await separatePage.masterFieldPref[3]).toHaveText('東京都')
      await expect(await separatePage.masterFieldCity[3]).toHaveText('千代田区')
      await expect(await separatePage.masterFieldTown[3]).toHaveText('一ツ橋（１丁目）')
    });
    it('3-can move to the detail page', async () => {
      await waitForMasterRows('1000000')
      const buttons = await separatePage.masterButtonMoveToDetail
      await buttons[3].waitForClickable()
      await buttons[3].clickStable()

      // The browser navigates to the detail page. Awaiting the assertions
      // retries until the detail page is loaded and the fields are populated.
      await expect(separatePage.detailFieldPostalCode).toHaveValue('1000003')
      await expect(separatePage.detailFieldPref).toHaveValue('東京都')
      await expect(separatePage.detailFieldCity).toHaveValue('千代田区')
      await expect(separatePage.detailFieldTown).toHaveValue('一ツ橋（１丁目）')
    })
    it('4-can back to the master page', async () => {
      const button = await separatePage.detailButtonMoveToMaster
      await button.waitForClickable()
      await button.clickStable()

      await expect(separatePage.navigator).toExist()
      await expect(separatePage.masterTable).toExist()
      await expect(separatePage.detailTable).not.toExist()
    })
    it('5-can edit on the detail page and affect to the result of the master page', async () => {
      await separatePage.open()
      await separatePage.navigator.waitForExist()
      await waitForMasterRows('1000000')

      const buttons = await separatePage.masterButtonMoveToDetail
      await buttons[6].waitForClickable()
      await buttons[6].clickStable()

      await expect(separatePage.detailFieldPostalCode).toHaveValue('1000006')
      await expect(separatePage.detailFieldPref).toHaveValue('東京都')
      await expect(separatePage.detailFieldCity).toHaveValue('千代田区')
      await expect(separatePage.detailFieldTown).toHaveValue('有楽町')

      const value = "######"
      const field = await separatePage.detailFieldTown
      await field.waitForEnabled()
      await field.setValue(value) // Set a value to the field
      await browser.waitUntil(async () => (await field.getValue()) === value,
        {...waitCondition, timeoutMsg: 'detail town field did not accept the value'})

      const button = await separatePage.detailButtonMoveToMaster
      await button.waitForClickable()
      await button.clickStable()

      await expect(separatePage.navigator).toExist()
      await expect(separatePage.masterTable).toExist()
      await expect(separatePage.detailTable).not.toExist()

      // The master table re-populates asynchronously after coming back.
      // Wait until the edited value is reflected on the master row.
      await waitForMasterRows('1000000')
      await waitForMasterTownValue('1000006', value)

      // Restore the original value so that repeated test runs
      // can verify the pristine data.
      await waitForMasterRows('1000000')
      await editTownViaDetail(6, '1000006', '有楽町')
      await waitForMasterRows('1000000')
      await waitForMasterTownValue('1000006', '有楽町')
    })
    it('6-can move to next page of navigator, and checking', async () => {
      await separatePage.open()
      await separatePage.navigator.waitForExist()
      await waitForMasterRows('1000000')

      // Do not click the navigator's update button here. Its asynchronous
      // re-render replaces the navigator buttons and can swallow the click
      // on the next button.
      await moveToNextPageAndWait('1006122')

      await separatePage.navigator.waitForExist()
      expect(await separatePage.navigator.isDisplayed({withinViewport: true})).toBe(true)
      expect(await separatePage.masterTable.isDisplayed({withinViewport: true})).toBe(true)
      expect(await separatePage.detailTable.isDisplayed({withinViewport: true})).toBe(false)

      expect(await separatePage.masterFieldPostalCode.length).toBe(100)
      expect(await separatePage.masterFieldPref.length).toBe(100)
      expect(await separatePage.masterFieldCity.length).toBe(100)
      expect(await separatePage.masterFieldTown.length).toBe(100)
      await expect(await separatePage.masterFieldPostalCode[0]).toHaveText('1006122')
      await expect(await separatePage.masterFieldPref[0]).toHaveText('東京都')
      await expect(await separatePage.masterFieldCity[0]).toHaveText('千代田区')
      await expect(await separatePage.masterFieldTown[0]).toHaveText('永田町山王パークタワー（２２階）')

      const buttons = await separatePage.masterButtonMoveToDetail
      await buttons[1].waitForClickable()
      await buttons[1].clickStable()

      await expect(separatePage.detailFieldPostalCode).toHaveValue('1006123')
      await expect(separatePage.detailFieldPref).toHaveValue('東京都')
      await expect(separatePage.detailFieldCity).toHaveValue('千代田区')
      await expect(separatePage.detailFieldTown).toHaveValue('永田町山王パークタワー（２３階）')

      const value = "######"
      const field = await separatePage.detailFieldTown
      await field.waitForEnabled()
      await field.setValue(value) // Set a value to the field
      await browser.waitUntil(async () => (await field.getValue()) === value,
        {...waitCondition, timeoutMsg: 'detail town field did not accept the value'})

      const button = await separatePage.detailButtonMoveToMaster
      await button.waitForClickable()
      await button.clickStable()

      await expect(separatePage.navigator).toExist()
      await expect(separatePage.masterTable).toExist()
      await expect(separatePage.detailTable).not.toExist()

      // The master table re-populates asynchronously after coming back.
      // Wait until 100 rows of the second page appear with the edited value.
      await waitForMasterRows('1006122')
      await waitForMasterTownValue('1006123', value)

      expect(await separatePage.masterFieldPostalCode.length).toBe(100)
      expect(await separatePage.masterFieldPref.length).toBe(100)
      expect(await separatePage.masterFieldCity.length).toBe(100)
      expect(await separatePage.masterFieldTown.length).toBe(100)
      const editedIndex = await findMasterRowIndex('1006123')
      expect(editedIndex).toBeGreaterThanOrEqual(0)
      await expect(await separatePage.masterFieldPref[editedIndex]).toHaveText('東京都')
      await expect(await separatePage.masterFieldCity[editedIndex]).toHaveText('千代田区')
      await expect(await separatePage.masterFieldTown[editedIndex]).toHaveText(value)

      // Restore the original value so that repeated test runs
      // can verify the pristine data.
      await waitForMasterRows('1006122')
      await editTownViaDetail(1, '1006123', '永田町山王パークタワー（２３階）')
      await waitForMasterRows('1006122')
      await waitForMasterTownValue('1006123', '永田町山王パークタワー（２３階）')
    })
    it('7-can back to scrolled position', async () => {
      await expect(separatePage.navigator).toExist()
      await expect(separatePage.masterTable).toExist()
      await moveToNextPageAndWait('1006407')

      await expect(separatePage.navigator).toExist()
      await expect(separatePage.masterTable).toExist()
      await expect(separatePage.detailTable).not.toExist()

      expect(await separatePage.masterFieldPostalCode.length).toBe(100)
      expect(await separatePage.masterFieldPref.length).toBe(100)
      expect(await separatePage.masterFieldCity.length).toBe(100)
      expect(await separatePage.masterFieldTown.length).toBe(100)
      await expect(await separatePage.masterFieldPostalCode[0]).toHaveText('1006407')
      await expect(await separatePage.masterFieldPref[0]).toHaveText('東京都')
      await expect(await separatePage.masterFieldCity[0]).toHaveText('千代田区')
      await expect(await separatePage.masterFieldTown[0]).toHaveText('丸の内東京ビルディング（７階）')

      const buttons = await separatePage.masterButtonMoveToDetail
      await buttons[99].waitForClickable()
      await buttons[99].clickStable()

      await expect(separatePage.detailFieldPostalCode).toHaveValue('1006633')
      await expect(separatePage.detailFieldPref).toHaveValue('東京都')
      await expect(separatePage.detailFieldCity).toHaveValue('千代田区')
      await expect(separatePage.detailFieldTown).toHaveValue('丸の内グラントウキョウサウスタワー（３３階）')

      const button = await separatePage.detailButtonMoveToMaster
      await button.waitForClickable()
      await button.clickStable()

      await expect(separatePage.navigator).toExist()
      await expect(separatePage.masterTable).toExist()

      await waitForMasterRows('1006407')

      // Wait until the scroll position is restored to the bottom row.
      await browser.waitUntil(async () => {
        const codes = await separatePage.masterFieldPostalCode
        if (codes.length !== 100) {
          return false
        }
        try {
          return (await codes[99].isDisplayed({withinViewport: true}))
            && !(await codes[0].isDisplayed({withinViewport: true}))
        } catch (e) {
          return false
        }
      }, {...waitCondition, timeoutMsg: 'Scrolled position was not restored'})
    })
  })
}
