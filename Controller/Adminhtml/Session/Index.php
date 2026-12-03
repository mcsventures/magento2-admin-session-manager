<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Controller\Adminhtml\Session;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Mconnect_AdminSessionManager::sessions';

    public function execute(): ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Page $resultPage */
        $resultPage = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $resultPage->setActiveMenu('Mconnect_AdminSessionManager::sessions');
        $resultPage->getConfig()->getTitle()->prepend(__('Active Admin Sessions'));
        return $resultPage;
    }
}
