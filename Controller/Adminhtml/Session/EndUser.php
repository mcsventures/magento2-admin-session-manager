<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Controller\Adminhtml\Session;

/**
 * Ends every open session of one admin user. POST user_id=<admin_user.user_id>.
 * Your own current session is kept.
 */
class EndUser extends AbstractEnd
{
    protected function endSessions(): void
    {
        $userId = (int)$this->getRequest()->getParam('user_id');
        $me = $this->_auth->getUser();
        if ($me && (int)$me->getId() === $userId && $this->getCurrentSessionId() <= 0) {
            $this->messageManager->addErrorMessage(
                __('Could not find your own session record, so nothing was ended. Sign out, sign in again and retry.')
            );
            return;
        }
        $count = $this->terminator->endUserSessions($userId, [$this->getCurrentSessionId()], $this->getActor());
        $this->messageManager->addSuccessMessage(__('%1 session(s) ended for this admin user.', $count));
    }
}
