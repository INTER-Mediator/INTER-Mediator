module.exports = (AuthPage, is2FA = false) => {
  describe('Login required page', () => {
    // After a failed login the server has to issue a fresh challenge.
    // Clicking the login button before it arrives fails silently, so
    // retry the click until the authentication proceeds.
    const clickLoginWithRetry = async () => {
      for (let i = 0; i < 3; i += 1) {
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click()
        const proceeded = await browser.waitUntil(async () => {
          try {
            const panelExists = await AuthPage.authPanel.isExisting()
            const panel2faExists = await AuthPage.auth2FAPanel.isExisting()
            return panel2faExists || !panelExists
          } catch (e) {
            return false
          }
        }, {timeout: 4000, interval: 200}).then(() => true).catch(() => false)
        if (proceeded) {
          return
        }
      }
    }

      const waiting = 1500
      let isJapanese = false
      if (process.platform === 'darwin') {
        isJapanese = true
      }

      let noInputMsg, failMsg, errorMsg, cantChangePWMsg, changePWMsg, successMsg2FA, failMsg2FA, wrongMsg2FA
      if (isJapanese) {
        noInputMsg = "ユーザー名ないしはパスワードが入力されていません"
        failMsg = "ユーザー名とパスワードを確認して、もう一度ログインをしてください"
        errorMsg = "認証エラー!"
        cantChangePWMsg = "パスワードの変更に失敗しました。旧パスワードが違うなどが考えられます"
        changePWMsg = "パスワードの変更に成功しました。新しいパスワードでログインをしてください"
        successMsg2FA = "登録してあるメールアドレスにコードを送りました。そのコードを入力してください。"
        failMsg2FA = "コードを入力してください。もしくはコードの桁数が違います。"
        wrongMsg2FA = "入力したコードが違います。"
      } else {
        noInputMsg = "You should input user and/or password."
        failMsg = "Retry to login. You should clarify the user and the password."
        errorMsg = "Authentication Error!"
        cantChangePWMsg = "Failure to change your password. Maybe the old password is not correct."
        changePWMsg = "Succeed to change your password. Login with the new password."
        successMsg2FA = "Any code was sent to the registered mail address now, so it should be entered here."
        failMsg2FA = "The code has to be entered, or the digit of the code is invalid."
        wrongMsg2FA = "The code doesn't match."
      }

      it('1-can open with the valid title.', async () => {
        await AuthPage.open()
        // browser.pause(waiting)
        await expect(AuthPage.navigator).not.toExist()
      })
      it('2-shows the login panel.', async () => {
        await expect(AuthPage.authPanel).toExist()
      })
      it('3-declines wrong account.', async () => {
        await AuthPage.authUsername.setValue("")
        await AuthPage.authPassword.setValue("")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click()
        await expect(AuthPage.authPanel).toExist()
        await expect(AuthPage.authLoginMessage).toHaveText(noInputMsg)

        await AuthPage.authUsername.setValue("dsakjjljl")
        await AuthPage.authPassword.setValue("dsakjjljl")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click()
        await expect(AuthPage.authPanel).toExist()
        await expect(AuthPage.authLoginMessage).toHaveText(failMsg)

        await AuthPage.authUsername.setValue("dsakjjljl")
        await AuthPage.authPassword.setValue("dsakjjljl")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click()
        await expect(AuthPage.authPanel).toExist()
        await AuthPage.authUsername.setValue("dsakjjljl")
        await AuthPage.authPassword.setValue("dsakjjljl")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click()
        await expect(AuthPage.authPanel).toExist()
        await AuthPage.authUsername.setValue("dsakjjljl")
        await AuthPage.authPassword.setValue("dsakjjljl")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click()
        await expect(AuthPage.authPanel).toExist() // Fail to login with wrong account 5 times.
        await AuthPage.authUsername.setValue("dsakjjljl")
        await AuthPage.authPassword.setValue("dsakjjljl")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click() // This is 6th try, and show the message.
        await expect(AuthPage.authPanel).not.toExist()
        await expect(AuthPage.authErrorMessage).toExist()
        await expect(AuthPage.authErrorMessage).toHaveText(errorMsg)
      })

      it('4-succeed login after 1 mistake.', async () => {
        await AuthPage.waitForTasksFinished()
        await browser.url(await browser.getUrl())
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
        await AuthPage.authUsername.setValue("dsakjjljl")
        await AuthPage.authPassword.setValue("dsakjjljl")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click() // One mistake to login
        await expect(AuthPage.authPanel).toExist()
        await expect(AuthPage.authLoginMessage).toHaveText(failMsg)

        await AuthPage.authUsername.setValue("user1")
        await AuthPage.authPassword.setValue("zuks69#bAkc")
        await clickLoginWithRetry() // Finally login succeed.
        await browser.pause(waiting)
        if (!is2FA) {
          await expect(AuthPage.auth2FAPanel).not.toExist()
          await expect(AuthPage.authPanel).not.toExist()
        } else {
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(successMsg2FA)

          await AuthPage.auth2FACode.setValue("99999999")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // One mistake to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(failMsg2FA)
          await AuthPage.auth2FACode.setValue("4444")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // One mistake to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(wrongMsg2FA)
          await AuthPage.auth2FACode.setValue("5555")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // Succeed to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).not.toExist()
        }
        await expect(AuthPage.logoutLink).toHaveText("Logout")
        await AuthPage.logoutLink.waitForClickable()
        await AuthPage.logoutLink.click()
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
      })

      it('5-succeed login after 2 mistake.', async () => {
        await AuthPage.waitForTasksFinished()
        await browser.url(await browser.getUrl())
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
        await AuthPage.authUsername.setValue("dsakjjljl")
        await AuthPage.authPassword.setValue("dsakjjljl")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click() // One mistake to login
        await expect(AuthPage.authPanel).toExist()
        await expect(AuthPage.authLoginMessage).toHaveText(failMsg)

        await AuthPage.authUsername.setValue("dsakjjljl")
        await AuthPage.authPassword.setValue("dsakjjljl")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click() // One more mistake to login
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
        await expect(AuthPage.authLoginMessage).toHaveText(failMsg)

        await AuthPage.authUsername.setValue("user1")
        await AuthPage.authPassword.setValue("zuks69#bAkc")
        await clickLoginWithRetry() // Finally login succeed.
        await browser.pause(waiting)
        if (!is2FA) {
          await expect(AuthPage.auth2FAPanel).not.toExist()
          await expect(AuthPage.authPanel).not.toExist()
        } else {
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(successMsg2FA)

          await AuthPage.auth2FACode.setValue("99999999")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // One mistake to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(failMsg2FA)
          await AuthPage.auth2FACode.setValue("4444")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // One mistake to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(wrongMsg2FA)
          await AuthPage.auth2FACode.setValue("5555")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // Succeed to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).not.toExist()
        }

        await expect(AuthPage.logoutLink).toHaveText("Logout")
        await AuthPage.logoutLink.waitForClickable()
        await AuthPage.logoutLink.click()
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
      })
      it('6-succeed login without mistake and continue to logging in.', async () => {
        // await browser.refresh()
        const $currentURL = await browser.getUrl()
        await browser.url($currentURL); // instead of refresh for stability
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authUsername.setValue("user1")
        await AuthPage.authPassword.setValue("zuks69#bAkc")
        await clickLoginWithRetry() // Finally login succeed.
        // await browser.pause(waiting)
        if (!is2FA) {
          await expect(AuthPage.auth2FAPanel).not.toExist()
          await expect(AuthPage.authPanel).not.toExist()
        } else {
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(successMsg2FA)
          await AuthPage.auth2FACode.setValue("5555")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // Succeed to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).not.toExist()
        }
        await browser.pause(waiting)
        await AuthPage.waitForTasksFinished()
        await browser.url(await browser.getUrl())
        await browser.pause(waiting)
        await expect(AuthPage.auth2FAPanel).not.toExist()
        await expect(AuthPage.authPanel).not.toExist() // Still logging in

        await expect(AuthPage.logoutLink).toHaveText("Logout")
        await AuthPage.logoutLink.waitForClickable()
        await AuthPage.logoutLink.click()
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist() // logged out
      })
      it('7-succeed login with sha-256 hashed users.', async () => {
        await AuthPage.waitForTasksFinished()
        await browser.url(await browser.getUrl())
        await AuthPage.authLoginButton.waitForClickable()
        await expect(AuthPage.authPanel).toExist()
        await AuthPage.authUsername.setValue("mig2m")
        await AuthPage.authPassword.setValue("zuks69#bAkc")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click() // login succeed.
        await browser.pause(waiting)
        if (!is2FA) {
          await expect(AuthPage.auth2FAPanel).not.toExist()
        } else {
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(successMsg2FA)
          await AuthPage.auth2FACode.setValue("5555")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // Succeed to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).not.toExist()
        }

        await AuthPage.waitForTasksFinished()
        await browser.url(await browser.getUrl())
        await browser.pause(waiting)
        await AuthPage.logoutLink.waitForClickable()
        await expect(AuthPage.authPanel).not.toExist() // Still logging in

        await expect(AuthPage.logoutLink).toHaveText("Logout")
        await AuthPage.logoutLink.waitForClickable()
        await AuthPage.logoutLink.click()
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist() // logged out

        await AuthPage.waitForTasksFinished()
        await browser.url(await browser.getUrl())
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
        await AuthPage.authUsername.setValue("mig2")
        await AuthPage.authPassword.setValue("zuks69#bAkc")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click() // login succeed.
        await browser.pause(waiting)
        if (!is2FA) {
          await expect(AuthPage.auth2FAPanel).not.toExist()
        } else {
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(successMsg2FA)

          await AuthPage.auth2FACode.setValue("99999999")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // One mistake to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(failMsg2FA)
          await AuthPage.auth2FACode.setValue("4444")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // One mistake to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(wrongMsg2FA)
          await AuthPage.auth2FACode.setValue("5555")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // Succeed to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).not.toExist()
        }

        await expect(AuthPage.logoutLink).toHaveText("Logout")
        await AuthPage.logoutLink.waitForClickable()
        await AuthPage.logoutLink.click()
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist() // logged out
      })

      it('8-works timeout to login.', async () => {
        await AuthPage.waitForTasksFinished()
        await browser.url(await browser.getUrl())
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
        await AuthPage.authUsername.setValue("user1")
        await AuthPage.authPassword.setValue("zuks69#bAkc")
        await clickLoginWithRetry() // Finally login succeed.
        await browser.pause(waiting * 3)
        if (!is2FA) {
          await expect(AuthPage.auth2FAPanel).not.toExist()
        } else {
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(successMsg2FA)

          await AuthPage.auth2FACode.setValue("99999999")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // One mistake to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(failMsg2FA)
          await AuthPage.auth2FACode.setValue("4444")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // One mistake to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(wrongMsg2FA)
          await AuthPage.auth2FACode.setValue("5555")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // Succeed to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).not.toExist()
        }

        await browser.pause(20000) // Wait for timeout

        await AuthPage.waitForTasksFinished()
        await browser.url(await browser.getUrl())
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist() // logged out
      })

      it('9-can change the password.', async () => {
        await AuthPage.waitForTasksFinished()
        await browser.url(await browser.getUrl())
        await AuthPage.authLoginButton.waitForClickable()
        await expect(AuthPage.authPanel).toExist()
        await AuthPage.authUsername.setValue("user1")
        await AuthPage.authPassword.setValue("dfjdjfadsklfjdksa")
        await AuthPage.authNewPassword.setValue("Aegae3ae")
        await AuthPage.authChangePWButton.waitForClickable()
        await AuthPage.authChangePWButton.click() // Change the password with wrong login info.
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
        await expect(AuthPage.authNewPasswordMessage).toHaveText(cantChangePWMsg) // Succeed to change by this message

        await AuthPage.waitForTasksFinished()
        await browser.url(await browser.getUrl())
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
        await AuthPage.authUsername.setValue("user1")
        await AuthPage.authPassword.setValue("zuks69#bAkc")
        await AuthPage.authNewPassword.setValue("Aegae3ae")
        await AuthPage.authChangePWButton.waitForClickable()
        await AuthPage.authChangePWButton.click() // Change the password
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
        await expect(AuthPage.authNewPasswordMessage).toHaveText(changePWMsg) // Succeed to change by this message

        await AuthPage.authUsername.setValue("user1")
        await AuthPage.authPassword.setValue("zuks69#bAkc")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click() // Fail to login with previous password
        await browser.pause(waiting)
        await expect(AuthPage.authPanel).toExist()
        await expect(AuthPage.authLoginMessage).toHaveText(failMsg)

        await AuthPage.authUsername.setValue("user1")
        await AuthPage.authPassword.setValue("Aegae3ae")
        await AuthPage.authLoginButton.waitForClickable()
        await AuthPage.authLoginButton.click() // can login with new password
        if (!is2FA) {
          // Wait for the login to complete before refreshing. Without this
          // confirmation, the refresh can abort the login in progress and
          // the page shows the login panel instead of the logout link.
          await expect(AuthPage.authPanel).not.toExist({wait: 15000})
          await AuthPage.logoutLink.waitForExist({timeout: 15000})
        } else {
          await expect(AuthPage.auth2FAPanel).toExist()
          await expect(AuthPage.auth2FAMessage).toHaveText(successMsg2FA)
          await AuthPage.auth2FACode.setValue("5555")
          await AuthPage.auth2FAButton.waitForClickable()
          await AuthPage.auth2FAButton.click() // Succeed to login
          await browser.pause(waiting)
          await expect(AuthPage.auth2FAPanel).not.toExist()
        }

        // Logout right away. Re-navigating here sometimes loses
        // the credential authentication state under parallel load,
        // and it is not essential for verifying the password change.
        // The logout reloads the page, so wait for pending tasks first.
        await AuthPage.waitForTasksFinished()
        await AuthPage.logoutLink.click()
        await expect(AuthPage.authPanel).toExist()
        await AuthPage.authUsername.setValue("user1")
        await AuthPage.authPassword.setValue("Aegae3ae")
        await AuthPage.authNewPassword.setValue("zuks69#bAkc")
        await AuthPage.authChangePWButton.waitForClickable()
        await AuthPage.authChangePWButton.click() // Back the password to previous one.
        await expect(AuthPage.authPanel).toExist()
        // Verify the password really reverted, otherwise the next suite
        // can not login with the original password anymore.
        await expect(AuthPage.authNewPasswordMessage).toHaveText(changePWMsg, {wait: 15000})
      })
    }
  )
}
