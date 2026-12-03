<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Controller\Adminhtml\Session;

/**
 * Ends one session. POST id=<admin_user_session.id>.
 */
class End extends AbstractEnd
{
    protected function endSessions(): void
    {
        $id = (int)$this->getRequest()->getParam('id');
        if ($id > 0 && $id === $this->getCurrentSessionId()) {
            $this->messageManager->addErrorMessage(
                __('This is your own session. Use Sign Out in the account menu instead.')
            );
            return;
        }
        if ($this->terminator->endSession($id, $this->getCurrentSessionId(), $this->getActor())) {
            $this->messageManager->addSuccessMessage(
                __('Session %1 ended. That admin is signed out on their next click.', $id)
            );
        } else {
            $this->messageManager->addNoticeMessage(__('Session %1 was not active, nothing changed.', $id));
        }
    }
}
