module.exports = (dualPage) => {
  const waitCondition = {timeout: 20000, interval: 250}

  // Wait until the master table is populated with 100 rows.
  // If firstPostalCode is given, also wait until the first row shows it,
  // which detects the completion of a page navigation or a re-render.
  const waitForMasterRows = async (firstPostalCode, timeout) => {
    const condition = timeout ? {...waitCondition, timeout} : waitCondition
    await browser.waitUntil(async () => {
      const codes = await dualPage.masterFieldPostalCode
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
        const nextButton = await dualPage.navigatorMoveButtonNext
        await nextButton.waitForClickable({timeout: 5000})
        await nextButton.click()
      } catch (e) {
        // The button may be rebuilt asynchronously, retry in the next loop.
      }
    }
    await waitForMasterRows(firstPostalCode)
  }

  // Wait until the detail town field shows the value.
  const waitForDetailTown = async (value) => {
    await browser.waitUntil(async () => {
      try {
        return (await dualPage.detailFieldTown.getValue()) === value
      } catch (e) {
        return false
      }
    }, {...waitCondition, timeoutMsg: `detail town field did not become '${value}'`})
  }

  // Wait until the town field of the row with the postal code shows the value.
  const waitForMasterTownValue = async (postalCode, value, timeout) => {
    const condition = timeout ? {...waitCondition, timeout} : waitCondition
    await browser.waitUntil(async () => {
      const codes = await dualPage.masterFieldPostalCode
      const towns = await dualPage.masterFieldTown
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
    }, {...condition, timeoutMsg: `masterTown of '${postalCode}' did not become '${value}'`})
  }

  // Set the detail town field and wait until the master row reflects it.
  // On the dual panes page there is no page transition forcing the field
  // to commit, so the change can occasionally be dropped when INTER-Mediator
  // re-renders concurrently. Retry the set+wait sequence a few times.
  const setDetailTownAndSyncMaster = async (postalCode, value) => {
    const field = await dualPage.detailFieldTown
    for (let attempt = 0; attempt < 3; attempt++) {
      await field.waitForEnabled()
      await field.setValue(value)
      try {
        await browser.waitUntil(async () => {
          try {
            return (await field.getValue()) === value
          } catch (e) {
            return false
          }
        }, {timeout: 5000, interval: 200})
      } catch (e) {
        // Even if the field does not show the value, try to confirm the master.
      }
      try {
        await waitForMasterTownValue(postalCode, value, 8000)
        return
      } catch (e) {
        // Not reflected yet, retry setting the value.
      }
    }
    await waitForMasterTownValue(postalCode, value)
  }

  describe('Master-Detail Page', () => {
    it('1-can show both master and detail area.', async () => {
      await expect(dualPage.navigator).toExist()
      expect(await dualPage.getNavigatorStyleDisplay()).not.toBe('none')
      await expect(dualPage.masterTable).toExist()
      expect(await dualPage.getMasterTableStyleDisplay()).not.toBe('none')
      await expect(dualPage.detailTable).toExist()
      expect(await dualPage.getDetailTableStyleDisplay()).not.toBe('none')
      expect(await dualPage.detailButtonMoveToMaster).not.toExist()
    });
    it('2-can show the data from database.', async () => {
      await waitForMasterRows('1000000')
      const masterCodes = await dualPage.masterFieldPostalCode
      const masterPrefs = await dualPage.masterFieldPref
      const masterCities = await dualPage.masterFieldCity
      const masterTowns = await dualPage.masterFieldTown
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
      await expect(dualPage.detailFieldPostalCode).toHaveValue('1000000')
      await expect(dualPage.detailFieldPref).toHaveValue('東京都')
      await expect(dualPage.detailFieldCity).toHaveValue('千代田区')
      await expect(dualPage.detailFieldTown).toHaveValue('以下に掲載がない場合')
    });
    it('3-can change the data on the detail area', async () => {
      await waitForMasterRows('1000000')
      const buttons = await dualPage.masterButtonMoveToDetail
      await buttons[1].clickStable()
      await expect(dualPage.detailFieldPostalCode).toHaveValue('1000001')
      await expect(dualPage.detailFieldPref).toHaveValue('東京都')
      await expect(dualPage.detailFieldCity).toHaveValue('千代田区')
      await waitForDetailTown('千代田')
      await buttons[2].clickStable()
      await expect(dualPage.detailFieldPostalCode).toHaveValue('1000002')
      await expect(dualPage.detailFieldPref).toHaveValue('東京都')
      await expect(dualPage.detailFieldCity).toHaveValue('千代田区')
      await waitForDetailTown('皇居外苑')
    })
    it('4-can edit on the detail page and affect to the result of the master page', async () => {
      await waitForMasterRows('1000000')
      const buttons = await dualPage.masterButtonMoveToDetail
      await buttons[3].clickStable()
      await expect(dualPage.detailFieldPostalCode).toHaveValue('1000003')
      const value = "######"
      // The master row is updated asynchronously after editing the detail field.
      await setDetailTownAndSyncMaster('1000003', value)

      // Restore the original value so that the following test suites
      // can verify the pristine data.
      await setDetailTownAndSyncMaster('1000003', '一ツ橋（１丁目）')
    })
    it('5-can move to next page of navigator, and checking', async () => {
      await moveToNextPageAndWait('1006122')

      expect(await dualPage.masterFieldPostalCode.length).toBe(100)
      expect(await dualPage.masterFieldPref.length).toBe(100)
      expect(await dualPage.masterFieldCity.length).toBe(100)
      expect(await dualPage.masterFieldTown.length).toBe(100)
      await expect(await dualPage.masterFieldPostalCode[0]).toHaveText('1006122')
      await expect(await dualPage.masterFieldPref[0]).toHaveText('東京都')
      await expect(await dualPage.masterFieldCity[0]).toHaveText('千代田区')
      await expect(await dualPage.masterFieldTown[0]).toHaveText('永田町山王パークタワー（２２階）')
      await expect(await dualPage.detailFieldPostalCode).toHaveValue('1006122')
      await expect(await dualPage.detailFieldPref).toHaveValue('東京都')
      await expect(await dualPage.detailFieldCity).toHaveValue('千代田区')
      await expect(await dualPage.detailFieldTown).toHaveValue('永田町山王パークタワー（２２階）')
    })
    it('6-can move to next page of navigator again, and checking', async () => {
      await moveToNextPageAndWait('1006407')

      expect(await dualPage.masterFieldPostalCode.length).toBe(100)
      expect(await dualPage.masterFieldPref.length).toBe(100)
      expect(await dualPage.masterFieldCity.length).toBe(100)
      expect(await dualPage.masterFieldTown.length).toBe(100)
      await expect(await dualPage.masterFieldPostalCode[0]).toHaveText('1006407')
      await expect(await dualPage.masterFieldPref[0]).toHaveText('東京都')
      await expect(await dualPage.masterFieldCity[0]).toHaveText('千代田区')
      await expect(await dualPage.masterFieldTown[0]).toHaveText('丸の内東京ビルディング（７階）')
      await expect(await dualPage.detailFieldPostalCode).toHaveValue('1006407')
      await expect(await dualPage.detailFieldPref).toHaveValue('東京都')
      await expect(await dualPage.detailFieldCity).toHaveValue('千代田区')
      await expect(await dualPage.detailFieldTown).toHaveValue('丸の内東京ビルディング（７階）')
    })
  })
}
