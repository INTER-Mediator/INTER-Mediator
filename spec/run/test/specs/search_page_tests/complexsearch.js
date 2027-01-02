module.exports = (searchPage) => {
  const waitCondition = {timeout: 30000, interval: 300}

  // Wait until the result list has count rows and the first row shows
  // firstPostalCode. The combination of the row count and the first row's
  // value detects the completion of the asynchronous re-render reliably.
  const waitForResults = async (count, firstPostalCode, timeout) => {
    const condition = timeout ? {...waitCondition, timeout} : waitCondition
    await browser.waitUntil(async () => {
      const codes = await searchPage.masterFieldPostalCode
      if (codes.length !== count) {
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
    }, {...condition, timeoutMsg: `Results were not ready (count=${count}, first='${firstPostalCode}')`})
  }

  // Run the action (setting conditions, clicking buttons) and wait for the
  // expected results. The action can be swallowed while INTER-Mediator
  // re-renders asynchronously, so retry the whole action+wait sequence.
  const actionAndWaitResults = async (action, count, firstPostalCode) => {
    for (let attempt = 0; attempt < 4; attempt++) {
      try {
        await waitForResults(count, firstPostalCode, 2500)
        return
      } catch (e) {
        // Not the expected results yet, so run the action below.
      }
      await action()
    }
    await waitForResults(count, firstPostalCode)
  }

  describe('Master-Detail Page', () => {
    /*
    f8 like '%中野%' OR f9 like '%中野%'
     */
    it('1-can OR search with multiple conditions.', async () => {
      await expect(searchPage.navigator).toExist()
      await expect(searchPage.masterTable).toExist()

      await actionAndWaitResults(async () => {
        await searchPage.button1.clickStable() // all global variable are false. OR operation
        await searchPage.searchCity.setValue("中野")
        await searchPage.searchTown.setValue("中野")
        await searchPage.searchAll.setValue("")
        await searchPage.searchButton.clickStable()
      }, 25, '1640000')

      const masterCodes = await searchPage.masterFieldPostalCode
      const masterPrefs = await searchPage.masterFieldPref
      const masterCities = await searchPage.masterFieldCity
      const masterTowns = await searchPage.masterFieldTown
      expect(masterCodes.length).toBe(25)
      expect(masterPrefs.length).toBe(25)
      expect(masterCities.length).toBe(25)
      expect(masterTowns.length).toBe(25)
      await expect(masterCodes[0]).toHaveText('1640000')
      await expect(masterPrefs[0]).toHaveText('東京都')
      await expect(masterCities[0]).toHaveText('中野区')
      await expect(masterTowns[0]).toHaveText('以下に掲載がない場合')
      await expect(masterCodes[24]).toHaveText('1920351')
      await expect(masterPrefs[24]).toHaveText('東京都')
      await expect(masterCities[24]).toHaveText('八王子市')
      await expect(masterTowns[24]).toHaveText('東中野')

      await searchPage.searchCity.setValue("")
      await searchPage.searchTown.setValue("")
    });
    /*
    f8 like '%中野%' AND f9 like '%中野%'
     */
    it('2-can AND search with multiple conditions.', async () => {
      await expect(searchPage.navigator).toExist()
      await expect(searchPage.masterTable).toExist()

      await actionAndWaitResults(async () => {
        await searchPage.button3.clickStable() // all global variable are false. AND operation
        await searchPage.searchCity.setValue("中野")
        await searchPage.searchTown.setValue("中野")
        await searchPage.searchButton.clickStable()
        await searchPage.sortAsc.clickStable()
      }, 2, '1640001')

      const masterCodes = await searchPage.masterFieldPostalCode
      const masterPrefs = await searchPage.masterFieldPref
      const masterCities = await searchPage.masterFieldCity
      const masterTowns = await searchPage.masterFieldTown
      expect(masterCodes.length).toBe(2)
      expect(masterPrefs.length).toBe(2)
      expect(masterCities.length).toBe(2)
      expect(masterTowns.length).toBe(2)
      await expect(masterCodes[0]).toHaveText('1640001')
      await expect(masterPrefs[0]).toHaveText('東京都')
      await expect(masterCities[0]).toHaveText('中野区')
      await expect(masterTowns[0]).toHaveText('中野')
      await expect(masterCodes[1]).toHaveText('1640003')
      await expect(masterPrefs[1]).toHaveText('東京都')
      await expect(masterCities[1]).toHaveText('中野区')
      await expect(masterTowns[1]).toHaveText('東中野')

      await searchPage.searchCity.setValue("")
      await searchPage.searchTown.setValue("")
    });
    /*
    (f8 like '%北%' OR f8 like '%南%') OR (f9 like '%北%' OR f9 like '%南%')
     */
    it('3-can OR search with multiple conditions in one search field.', async () => {
      await expect(searchPage.navigator).toExist()
      await expect(searchPage.masterTable).toExist()

      await actionAndWaitResults(async () => {
        await searchPage.button4.clickStable() // all global variable are false. OR operation
        await searchPage.searchCity.setValue("")
        await searchPage.searchTown.setValue("")
        await searchPage.searchAll.setValue("北 南")
        await searchPage.searchButton.clickStable()
      }, 255, '1010036')

      const masterCodes = await searchPage.masterFieldPostalCode
      const masterPrefs = await searchPage.masterFieldPref
      const masterCities = await searchPage.masterFieldCity
      const masterTowns = await searchPage.masterFieldTown
      expect(masterCodes.length).toBe(255)
      expect(masterPrefs.length).toBe(255)
      expect(masterCities.length).toBe(255)
      expect(masterTowns.length).toBe(255)
      await expect(masterCodes[0]).toHaveText('1010036')
      await expect(masterPrefs[0]).toHaveText('東京都')
      await expect(masterCities[0]).toHaveText('千代田区')
      await expect(masterTowns[0]).toHaveText('神田北乗物町')
      await expect(masterCodes[254]).toHaveText('2080013')
      await expect(masterPrefs[254]).toHaveText('東京都')
      await expect(masterCities[254]).toHaveText('武蔵村山市')
      await expect(masterTowns[254]).toHaveText('大南')
      await searchPage.searchAll.setValue("")
    });
    /*
    (f8 like '%北%' OR f8 like '%南%') AND (f9 like '%北%' OR f9 like '%南%')
     */
    it('4-can AND search with multiple conditions in one search field.', async () => {
      await expect(searchPage.navigator).toExist()
      await expect(searchPage.masterTable).toExist()

      await actionAndWaitResults(async () => {
        await searchPage.button5.clickStable() // all global variable are false. AND operation
        await searchPage.searchCity.setValue("")
        await searchPage.searchTown.setValue("")
        await searchPage.searchAll.setValue("北 南")
        await searchPage.searchButton.clickStable()
      }, 1, '1150044')

      expect(await searchPage.masterFieldPostalCode.length).toBe(1)
      expect(await searchPage.masterFieldPref.length).toBe(1)
      expect(await searchPage.masterFieldCity.length).toBe(1)
      expect(await searchPage.masterFieldTown.length).toBe(1)
      const masterCodes = await searchPage.masterFieldPostalCode
      const masterPrefs = await searchPage.masterFieldPref
      const masterCities = await searchPage.masterFieldCity
      const masterTowns = await searchPage.masterFieldTown
      await expect(masterCodes[0]).toHaveText('1150044')
      await expect(masterPrefs[0]).toHaveText('東京都')
      await expect(masterCities[0]).toHaveText('北区')
      await expect(masterTowns[0]).toHaveText('赤羽南')

      await searchPage.searchAll.setValue("")
    });
  })
}
