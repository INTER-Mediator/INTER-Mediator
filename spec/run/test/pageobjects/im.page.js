/**
 * main page object containing all methods, selectors and functionality
 * that is shared across all page objects
 */
module.exports = class IMPage {
  /**
   * Opens a sub page of the page
   * @param path path of the sub page (e.g. /path/to/page.html)
   */
  async open(path,isNewWindow=false)  {
    if(isNewWindow){
      // browser.newWindow() does not resolve relative URLs against baseUrl
      // unlike browser.url(), so build an absolute URL here.
      const absUrl = new URL(path, browser.options.baseUrl).href
      return browser.newWindow(absUrl)
    }
    return browser.url(path)
  }

  async setTitle(title){
    await browser.execute((title) => {
      window.document.title = title
      return true
    }, title)
  }

  /**
   * Waits until INTER-Mediator's task queue is empty, which means all
   * pending saves and reads are finished. Navigating away while the queue
   * is not empty triggers the beforeunload dialog and blocks the session.
   */
  async waitForTasksFinished(timeout = 15000) {
    const isQueueEmpty = async () => {
      try {
        return await browser.execute(() => {
          return typeof IMLibQueue === 'undefined' || IMLibQueue.tasks.length === 0
        })
      } catch (e) {
        return false
      }
    }
    // A task is queued asynchronously after a response is processed, so
    // a momentary empty queue does not mean the work is finished. The
    // queue is required to stay empty for a while before navigating.
    await browser.waitUntil(async () => {
      if (!(await isQueueEmpty())) {
        return false
      }
      await browser.pause(700)
      return await isQueueEmpty()
    }, {timeout, interval: 300, timeoutMsg: 'INTER-Mediator task queue was not empty in time'})
  }

  /**
   * Removes the beforeunload event handlers of INTER-Mediator. chromedriver
   * can not handle the beforeunload dialog at all, and once it opens every
   * following command fails. This is a safety net before navigating away.
   */
  async removeBeforeUnloadHandler() {
    await browser.execute(() => {
      if (typeof INTERMediatorLib !== 'undefined' && INTERMediatorLib.eventInfos) {
        INTERMediatorLib.eventInfos.forEach((info) => {
          if (info.event === 'beforeunload') {
            info.node.removeEventListener(info.event, info.function)
          }
        })
      }
    }).catch(() => {
      // The browser context can be unavailable, and it is just a safety net.
    })
  }
  /**
   * define selectors using getter methods
   */
  get navigator() {
    return $('#IM_NAVIGATOR');
  }

  get navigatorUpdateButton() {
    return $('#IM_NAVIGATOR .IM_NAV_update_button');
  }

  get navigatorInfo() {
    return $('#IM_NAVIGATOR .IM_NAV_info');
  }

  get navigatorMoveButtons() {
    return $$('#IM_NAVIGATOR .IM_NAV_move_button');
  }

  get navigatorMoveButtonFirst() {
    return $$('#IM_NAVIGATOR .IM_NAV_move_button')[0];
  }

  get navigatorMoveButtonPrevious() {
    return $$('#IM_NAVIGATOR .IM_NAV_move_button')[1];
  }

  get navigatorMoveButtonNext() {
    return $$('#IM_NAVIGATOR .IM_NAV_move_button')[2];
  }

  get navigatorMoveButtonLast() {
    return $$('#IM_NAVIGATOR .IM_NAV_move_button')[3];
  }

  get navigatorDeleteButton() {
    return $('#IM_NAVIGATOR .IM_NAV_delete_button');
  }

  get navigatorInsertButton() {
    return $('#IM_NAVIGATOR .IM_NAV_insert_button');
  }

  get navigatorCopyButton() {
    return $('#IM_NAVIGATOR .IM_NAV_copy_button');
  }

  get authPanel() {
    return $('#_im_authpanel')
  }

  get authUsername() {
    return $('#_im_username');
  }

  get authPassword() {
    return $('#_im_password');
  }

  get authNewPassword() {
    return $('#_im_newpassword');
  }

  get authLoginButton() {
    return $('#_im_authbutton');
  }

  get authChangePWButton() {
    return $('#_im_changebutton');
  }

  get authLoginMessage(){
    return $('#_im_login_message')
  }

  get authErrorMessage() {
    return $('#_im_autherrormessage')
  }

  get authNewPasswordMessage() {
    return $('#_im_newpass_message')
  }

  get auth2FAPanel(){
    return $('#_im_authpanel_2FA')
  }

  get auth2FACode(){
    return $('#_im_code_2FA')
  }

  get auth2FAButton(){
    return $('#_im_authbutton_2FA')
  }
  get auth2FAMessage(){
    return $('#_im_explain_2FA')
  }
}
