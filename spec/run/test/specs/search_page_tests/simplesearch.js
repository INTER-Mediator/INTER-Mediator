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

  describe('Searching Page', () => {
    it('1-can show the Listing area, and showing all postalcode data.', async () => {
      await searchPage.navigator.waitForExist()
      await expect(searchPage.navigator).toExist()
      await expect(searchPage.masterTable).toExist()

      await actionAndWaitResults(async () => {
        await searchPage.button1.clickStable() // all global variable are false. OR operation
      }, 3654, '1000000')

      const masterCodes = await searchPage.masterFieldPostalCode
      const masterPrefs = await searchPage.masterFieldPref
      const masterCities = await searchPage.masterFieldCity
      const masterTowns = await searchPage.masterFieldTown
      expect(masterCodes.length).toBe(3654)
      expect(masterPrefs.length).toBe(3654)
      expect(masterCities.length).toBe(3654)
      expect(masterTowns.length).toBe(3654)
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
    /*
    f3 = "1710052"
     */
    it('2-can search from a postal code.', async () => {
      await actionAndWaitResults(async () => {
        await searchPage.button1.clickStable() // all global variable are false. OR operation
        await searchPage.searchPostalCode.setValue("1710052")
        await searchPage.searchButton.clickStable()
      }, 1, '1710052')

      const masterCodes = await searchPage.masterFieldPostalCode
      const masterPrefs = await searchPage.masterFieldPref
      const masterCities = await searchPage.masterFieldCity
      const masterTowns = await searchPage.masterFieldTown
      expect(masterCodes.length).toBe(1)
      expect(masterPrefs.length).toBe(1)
      expect(masterCities.length).toBe(1)
      expect(masterTowns.length).toBe(1)
      await expect(masterCodes[0]).toHaveText('1710052')
      await expect(masterPrefs[0]).toHaveText('東京都')
      await expect(masterCities[0]).toHaveText('豊島区')
      await expect(masterTowns[0]).toHaveText('南長崎')
      await searchPage.searchPostalCode.setValue("")
    });
    /*
    f8 like '%中%' OR f9 like '%中%'
     */
    it('3-can search from a part of string.', async () => {
      await actionAndWaitResults(async () => {
        await searchPage.button1.clickStable() // all global variable are false. OR operation
        await searchPage.searchAll.setValue("中")
        await searchPage.searchButton.clickStable()
        await searchPage.sortAsc.clickStable()
      }, 282, '1001623')

      const masterCodes = await searchPage.masterFieldPostalCode
      const masterPrefs = await searchPage.masterFieldPref
      const masterCities = await searchPage.masterFieldCity
      const masterTowns = await searchPage.masterFieldTown
      expect(masterCodes.length).toBe(282)
      expect(masterPrefs.length).toBe(282)
      expect(masterCities.length).toBe(282)
      expect(masterTowns.length).toBe(282)
      await expect(masterCodes[0]).toHaveText('1001623')
      await expect(masterPrefs[0]).toHaveText('東京都')
      await expect(masterCities[0]).toHaveText('八丈島八丈町')
      await expect(masterTowns[0]).toHaveText('中之郷')
      await expect(masterCodes[281]).toHaveText('2080035')
      await expect(masterPrefs[281]).toHaveText('東京都')
      await expect(masterCities[281]).toHaveText('武蔵村山市')
      await expect(masterTowns[281]).toHaveText('中原')
    });
    it('4-can resort with sorting button.', async () => {
      await actionAndWaitResults(async () => {
        await searchPage.sortDesc.clickStable()
      }, 282, '2080035')

      const masterCodes = await searchPage.masterFieldPostalCode
      const masterPrefs = await searchPage.masterFieldPref
      const masterCities = await searchPage.masterFieldCity
      const masterTowns = await searchPage.masterFieldTown
      expect(masterCodes.length).toBe(282)
      await expect(masterCodes[281]).toHaveText('1001623')
      await expect(masterPrefs[281]).toHaveText('東京都')
      await expect(masterCities[281]).toHaveText('八丈島八丈町')
      await expect(masterTowns[281]).toHaveText('中之郷')
      await expect(masterCodes[0]).toHaveText('2080035')
      await expect(masterPrefs[0]).toHaveText('東京都')
      await expect(masterCities[0]).toHaveText('武蔵村山市')
      await expect(masterTowns[0]).toHaveText('中原')
      await searchPage.searchAll.setValue("")
    });
    /*
   f8 like '%中%' AND f9 like '%中%'
    */
    it('5-can search from a part of string.', async () => {
      await expect(searchPage.navigator).toExist()
      await expect(searchPage.masterTable).toExist()

      await actionAndWaitResults(async () => {
        await searchPage.button2.clickStable() // all global variable are false. AND operation
        await searchPage.searchAll.setValue("中")
        await searchPage.searchButton.clickStable()
        await searchPage.sortAsc.clickStable()
      }, 5, '1030008')

      const masterCodes = await searchPage.masterFieldPostalCode
      const masterPrefs = await searchPage.masterFieldPref
      const masterCities = await searchPage.masterFieldCity
      const masterTowns = await searchPage.masterFieldTown
      expect(masterCodes.length).toBe(5)
      expect(masterPrefs.length).toBe(5)
      expect(masterCities.length).toBe(5)
      expect(masterTowns.length).toBe(5)
      await expect(masterCodes[0]).toHaveText('1030008')
      await expect(masterPrefs[0]).toHaveText('東京都')
      await expect(masterCities[0]).toHaveText('中央区')
      await expect(masterTowns[0]).toHaveText('日本橋中洲')
      await expect(masterCodes[4]).toHaveText('1830055')
      await expect(masterPrefs[4]).toHaveText('東京都')
      await expect(masterCities[4]).toHaveText('府中市')
      await expect(masterTowns[4]).toHaveText('府中町')
      await searchPage.searchAll.setValue("")
    });
  })
}
