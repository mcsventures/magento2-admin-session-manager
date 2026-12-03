<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Controller\Adminhtml\Session;

/**
 * Ends every open admin session except the one making this request.
 */
class EndOthers extends AbstractEnd
{
    protected function endSessions(): void
    {
        $current = $this->getCurrentSessionId();
        if ($current <= 0) {
            $this->messageManager->addErrorMessage(
                __('Could not find your own session record, so nothing was ended. Sign out, sign in again and retry.')
            );
            return;
        }
        $count = $this->terminator->endAllSessions([$current], $this->getActor());
        $this->messageManager->addSuccessMessage(__('%1 session(s) ended. Your own session is still signed in.', $count));
    }
}
