module.exports = (mdPage) => {
  const waitCondition = {timeout: 20000, interval: 250}

  // Wait until the master table is populated with 100 rows.
  // If firstPostalCode is given, also wait until the first row shows it,
  // which detects the completion of a page navigation or a re-render.
  const waitForMasterRows = async (firstPostalCode, timeout) => {
    const condition = timeout ? {...waitCondition, timeout} : waitCondition
    await browser.waitUntil(async () => {
      const codes = await mdPage.masterFieldPostalCode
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
        const nextButton = await mdPage.navigatorMoveButtonNext
        await nextButton.waitForClickable({timeout: 5000})
        await nextButton.click()
      } catch (e) {
        // The button may be rebuilt asynchronously, retry in the next loop.
      }
    }
    await waitForMasterRows(firstPostalCode)
  }

  // Wait until the master/detail visibility state matches the expectation.
  const waitForDisplayState = async (masterShown) => {
    await browser.waitUntil(async () => {
      const masterDisplay = await mdPage.getMasterTableStyleDisplay()
      const detailDisplay = await mdPage.getDetailTableStyleDisplay()
      if (masterShown) {
        return masterDisplay !== 'none' && detailDisplay === 'none'
      }
      return masterDisplay === 'none' && detailDisplay !== 'none'
    }, {...waitCondition, timeoutMsg: `Display state did not become masterShown=${masterShown}`})
  }

  // Wait until the town field of the row with the postal code shows the value.
  const waitForMasterTownValue = async (postalCode, value) => {
    await browser.waitUntil(async () => {
      const codes = await mdPage.masterFieldPostalCode
      const towns = await mdPage.masterFieldTown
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
    const codes = await mdPage.masterFieldPostalCode
    for (let i = 0; i < codes.length; i++) {
      if ((await codes[i].getText()) === postalCode) {
        return i
      }
    }
    return -1
  }

  // Open the detail of the row, set the town value and go back to the master.
  const editTownViaDetail = async (buttonIndex, postalCode, value) => {
    const buttons = await mdPage.masterButtonMoveToDetail
    await buttons[buttonIndex].waitForClickable()
    await buttons[buttonIndex].clickStable()
    await expect(mdPage.detailFieldPostalCode).toHaveValue(postalCode)
    const field = await mdPage.detailFieldTown
    await field.waitForEnabled()
    await field.setValue(value)
    await browser.waitUntil(async () => {
      try {
        return (await field.getValue()) === value
      } catch (e) {
        return false
      }
    }, {...waitCondition, timeoutMsg: 'detail town field did not accept the value'})
    const button = await mdPage.detailButtonMoveToMaster
    await button.waitForClickable()
    await button.clickStable()
    await waitForDisplayState(true)
  }

  describe('Master-Detail Page', () => {
    it('1-can show the Master area, and disappear the Detail area.', async () => {
      await browser.refresh() // For stability
      await mdPage.navigatorUpdateButton.waitForClickable() // For stability
      await expect(mdPage.navigator).toExist()
      expect(await mdPage.getNavigatorStyleDisplay()).not.toBe('none')
      await expect(mdPage.masterTable).toExist()
      expect(await mdPage.getMasterTableStyleDisplay()).not.toBe('none')
      await expect(mdPage.detailTable).toExist()
      expect(await mdPage.getDetailTableStyleDisplay()).toBe('none')
    });
    it('2-can show the data from database.', async () => {
      await waitForMasterRows('1000000')
      const masterCodes = await mdPage.masterFieldPostalCode
      const masterPrefs = await mdPage.masterFieldPref
      const masterCities = await mdPage.masterFieldCity
      const masterTowns = await mdPage.masterFieldTown
      expect(masterCodes.length).toBe(100)
      expect(masterPrefs.length).toBe(100)
      expect(masterCities.length).toBe(100)
      expect(masterTowns.length).toBe(100)
      await expect(masterCodes[0]).toHaveText('1000000')
      await expect(masterPrefs[0]).toHaveText('東京都')
      await expect(masterCities[0]).toHaveText('千代田区')
      await expect(masterTowns[0]).toHaveText('以下に掲載がない場合')
      await expect(masterCodes[1]).toHaveText('1000001')
      await expect(masterPrefs[1]).toHaveText('東京都')
      await expect(masterCities[1]).toHaveText('千代田区')
      await expect(masterTowns[1]).toHaveText('千代田')
      await expect(masterCodes[2]).toHaveText('1000002')
      await expect(masterPrefs[2]).toHaveText('東京都')
      await expect(masterCities[2]).toHaveText('千代田区')
      await expect(masterTowns[2]).toHaveText('皇居外苑')
      await expect(masterCodes[3]).toHaveText('1000003')
      await expect(masterPrefs[3]).toHaveText('東京都')
      await expect(masterCities[3]).toHaveText('千代田区')
      await expect(masterTowns[3]).toHaveText('一ツ橋（１丁目）')
    });
    it('3-can move to the detail page', async () => {
      await waitForMasterRows('1000000')
      const buttons = await mdPage.masterButtonMoveToDetail
      await buttons[3].clickStable()

      await expect(mdPage.detailFieldPostalCode).toHaveValue('1000003')
      await expect(mdPage.detailFieldPref).toHaveValue('東京都')
      await expect(mdPage.detailFieldCity).toHaveValue('千代田区')
      await expect(mdPage.detailFieldTown).toHaveValue('一ツ橋（１丁目）')

      await waitForDisplayState(false)
      await expect(mdPage.navigator).toExist()
      expect(await mdPage.getNavigatorStyleDisplay()).toBe('none')
      await expect(mdPage.masterTable).toExist()
      await expect(mdPage.detailTable).toExist()
    })
    it('4-can back to the master page', async () => {
      const button = await mdPage.detailButtonMoveToMaster
      await button.waitForClickable()
      await button.clickStable()

      await waitForDisplayState(true)
      await expect(mdPage.navigator).toExist()
      expect(await mdPage.getNavigatorStyleDisplay()).not.toBe('none')
      await expect(mdPage.masterTable).toExist()
      await expect(mdPage.detailTable).toExist()
    })
    it('5-can edit on the detail page and affect to the result of the master page', async () => {
      await waitForMasterRows('1000000')
      const buttons = await mdPage.masterButtonMoveToDetail
      await buttons[4].clickStable()

      await expect(mdPage.detailFieldPostalCode).toHaveValue('1000004')
      await expect(mdPage.detailFieldPref).toHaveValue('東京都')
      await expect(mdPage.detailFieldCity).toHaveValue('千代田区')
      await expect(mdPage.detailFieldTown).toHaveValue('大手町（次のビルを除く）')

      await waitForDisplayState(false)

      const value = "######"
      const field = await mdPage.detailFieldTown
      await field.waitForEnabled()
      await field.setValue(value) // Set a value to the field
      await browser.waitUntil(async () => (await field.getValue()) === value,
        {...waitCondition, timeoutMsg: 'detail town field did not accept the value'})

      const button = await mdPage.detailButtonMoveToMaster
      await button.waitForClickable()
      await button.clickStable()

      await waitForDisplayState(true)
      await expect(mdPage.navigator).toExist()
      expect(await mdPage.getNavigatorStyleDisplay()).not.toBe('none')

      // The master table re-renders asynchronously after coming back.
      // Wait until the edited value is reflected on the master row.
      await waitForMasterRows('1000000')
      await waitForMasterTownValue('1000004', value)

      // Restore the original value so that the following test suites
      // can verify the pristine data.
      await waitForMasterRows('1000000')
      await editTownViaDetail(4, '1000004', '大手町（次のビルを除く）')
      await waitForMasterRows('1000000')
      await waitForMasterTownValue('1000004', '大手町（次のビルを除く）')
    })
    it('6-can move to next page of navigator, and checking', async () => {
      await waitForMasterRows('1000000')
      await moveToNextPageAndWait('1006122')

      const masterCodes = await mdPage.masterFieldPostalCode
      const masterPrefs = await mdPage.masterFieldPref
      const masterCities = await mdPage.masterFieldCity
      const masterTowns = await mdPage.masterFieldTown
      expect(masterCodes.length).toBe(100)
      expect(masterPrefs.length).toBe(100)
      expect(masterCities.length).toBe(100)
      expect(masterTowns.length).toBe(100)
      await expect(masterCodes[0]).toHaveText('1006122')
      await expect(masterPrefs[0]).toHaveText('東京都')
      await expect(masterCities[0]).toHaveText('千代田区')
      await expect(masterTowns[0]).toHaveText('永田町山王パークタワー（２２階）')

      const buttons = await mdPage.masterButtonMoveToDetail
      await buttons[1].clickStable()
      await mdPage.detailButtonMoveToMaster.waitForExist()

      await expect(mdPage.detailFieldPostalCode).toHaveValue('1006123')
      await expect(mdPage.detailFieldPref).toHaveValue('東京都')
      await expect(mdPage.detailFieldCity).toHaveValue('千代田区')
      await expect(mdPage.detailFieldTown).toHaveValue('永田町山王パークタワー（２３階）')

      await waitForDisplayState(false)

      const value = "######"
      const field = await mdPage.detailFieldTown
      await field.waitForEnabled()
      await field.setValue(value) // Set a value to the field
      await browser.waitUntil(async () => (await field.getValue()) === value,
        {...waitCondition, timeoutMsg: 'detail town field did not accept the value'})

      const button = await mdPage.detailButtonMoveToMaster
      await button.waitForClickable()
      await button.clickStable()

      await waitForDisplayState(true)
      await expect(mdPage.navigator).toExist()
      expect(await mdPage.getNavigatorStyleDisplay()).not.toBe('none')

      // The master table re-renders asynchronously after coming back.
      // Wait until 100 rows of the second page appear with the edited value.
      await waitForMasterRows('1006122')
      await waitForMasterTownValue('1006123', value)

      const masterCodesAfter = await mdPage.masterFieldPostalCode
      const masterPrefsAfter = await mdPage.masterFieldPref
      const masterCitiesAfter = await mdPage.masterFieldCity
      const masterTownsAfter = await mdPage.masterFieldTown
      expect(masterCodesAfter.length).toBe(100)
      expect(masterPrefsAfter.length).toBe(100)
      expect(masterCitiesAfter.length).toBe(100)
      expect(masterTownsAfter.length).toBe(100)
      const editedIndex = await findMasterRowIndex('1006123')
      expect(editedIndex).toBeGreaterThanOrEqual(0)
      await expect(masterPrefsAfter[editedIndex]).toHaveText('東京都')
      await expect(masterCitiesAfter[editedIndex]).toHaveText('千代田区')
      await expect(masterTownsAfter[editedIndex]).toHaveText(value)

      // Restore the original value so that the following test suites
      // can verify the pristine data.
      await waitForMasterRows('1006122')
      await editTownViaDetail(1, '1006123', '永田町山王パークタワー（２３階）')
      await waitForMasterRows('1006122')
      await waitForMasterTownValue('1006123', '永田町山王パークタワー（２３階）')
    })
    it('7-can back to scrolled position', async () => {
      await moveToNextPageAndWait('1006407')

      const masterCodes = await mdPage.masterFieldPostalCode
      const masterPrefs = await mdPage.masterFieldPref
      const masterCities = await mdPage.masterFieldCity
      const masterTowns = await mdPage.masterFieldTown
      expect(masterCodes.length).toBe(100)
      expect(masterPrefs.length).toBe(100)
      expect(masterCities.length).toBe(100)
      expect(masterTowns.length).toBe(100)
      await expect(masterCodes[0]).toHaveText('1006407')
      await expect(masterPrefs[0]).toHaveText('東京都')
      await expect(masterCities[0]).toHaveText('千代田区')
      await expect(masterTowns[0]).toHaveText('丸の内東京ビルディング（７階）')

      const buttons = await mdPage.masterButtonMoveToDetail
      await buttons[99].clickStable()
      await mdPage.detailButtonMoveToMaster.waitForExist()

      await expect(mdPage.detailFieldPostalCode).toHaveValue('1006633')
      await expect(mdPage.detailFieldPref).toHaveValue('東京都')
      await expect(mdPage.detailFieldCity).toHaveValue('千代田区')
      await expect(mdPage.detailFieldTown).toHaveValue('丸の内グラントウキョウサウスタワー（３３階）')

      await waitForDisplayState(false)

      const button = await mdPage.detailButtonMoveToMaster
      await button.waitForClickable()
      await button.clickStable()

      await waitForDisplayState(true)
      await expect(mdPage.navigator).toExist()
      expect(await mdPage.getNavigatorStyleDisplay()).not.toBe('none')

      await waitForMasterRows('1006407')

      // Wait until the scroll position is restored to the bottom row.
      await browser.waitUntil(async () => {
        const codes = await mdPage.masterFieldPostalCode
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
