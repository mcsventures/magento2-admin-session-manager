<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Controller\Adminhtml\Session;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Mconnect\AdminSessionManager\Model\Config;
use Mconnect\AdminSessionManager\Model\SessionTerminator;

/**
 * Shared code for the three POST actions that end sessions.
 */
abstract class AbstractEnd extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Mconnect_AdminSessionManager::end';

    /** @var SessionTerminator */
    protected $terminator;

    /** @var Config */
    protected $config;

    public function __construct(Context $context, SessionTerminator $terminator, Config $config)
    {
        parent::__construct($context);
        $this->terminator = $terminator;
        $this->config = $config;
    }

    public function execute(): ResultInterface
    {
        if (!$this->_formKeyValidator->validate($this->getRequest())) {
            $this->messageManager->addErrorMessage(__('Invalid form key. Reload the page and try again.'));
            return $this->redirectBack();
        }
        if (!$this->config->isPageEnabled()) {
            $this->messageManager->addErrorMessage(
                __('Admin Session Manager is disabled in Stores > Configuration > M-Connect Media > Admin Session Manager.')
            );
            return $this->redirectBack();
        }
        try {
            $this->endSessions();
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Could not end the session(s): %1', $e->getMessage()));
        }
        return $this->redirectBack();
    }

    /**
     * Does the work and adds the result message.
     */
    abstract protected function endSessions(): void;

    protected function getCurrentSessionId(): int
    {
        return (int)$this->_auth->getAuthStorage()->getAdminSessionInfoId();
    }

    protected function getActor(): string
    {
        $user = $this->_auth->getUser();
        return $user ? (string)$user->getUserName() : 'unknown';
    }

    private function redirectBack(): Redirect
    {
        $params = [];
        foreach (['state', 'username'] as $key) {
            $value = (string)$this->getRequest()->getParam($key, '');
            if ($value !== '') {
                $params[$key] = $value;
            }
        }
        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        return $redirect->setPath('*/*/index', ['_query' => $params]);
    }
}
