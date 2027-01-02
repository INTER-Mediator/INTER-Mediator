const EditingPage = require('./editing.page');

/**
 * sub page containing specific selectors and methods for a specific page
 */
class FormPagePostgreSQL extends EditingPage {

  open() {
    return super.open('samples/E2E-Test/EditingPage/Editing_PostgreSQL.html');
  }

  async reopen() {
    // Navigating while the task queue is not empty triggers the
    // beforeunload dialog, so wait for pending tasks first.
    // The field editing commits on blur, and the task is queued after that.
    // Navigating while a field keeps the focus causes the commit at the
    // navigation timing, which fires the beforeunload dialog. So the focus
    // has to be moved out before waiting for the task queue.
    await browser.execute(() => {
      if (window.document.activeElement && window.document.activeElement.blur) {
        window.document.activeElement.blur()
      }
    })
    await this.waitForTasksFinished()
    // chromedriver can not handle the beforeunload dialog at all, and
    // once it opens every following command fails. The queue is already
    // empty here, but as a safety net the handler is removed so that an
    // unexpected dialog never blocks the session.
    await browser.execute(() => {
      if (typeof INTERMediatorLib !== 'undefined' && INTERMediatorLib.eventInfos) {
        INTERMediatorLib.eventInfos.forEach((info) => {
          if (info.event === 'beforeunload') {
            info.node.removeEventListener(info.event, info.function)
          }
        })
      }
    })
    const id = await this.fieldId.getText()
    return super.open(`samples/E2E-Test/EditingPage/Editing_PostgreSQL.html?id=${id}`);
  }
}

module.exports = new FormPagePostgreSQL();
