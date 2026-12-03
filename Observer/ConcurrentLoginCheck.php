<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Mconnect\AdminSessionManager\Model\AlertSender;
use Mconnect\AdminSessionManager\Model\Config;
use Mconnect\AdminSessionManager\Model\SessionReader;
use Psr\Log\LoggerInterface;

/**
 * backend_auth_user_login_success, payload ['user' => Magento\User\Model\User]
 * (dispatched in Magento\Backend\Model\Auth::login()).
 *
 * The event fires before Magento\Security\Model\Plugin\Auth::afterLogin() creates the row for the
 * new session and, with Admin Account Sharing off, ends the user's older sessions. So the active
 * rows found here are all older sessions of this user.
 */
class ConcurrentLoginCheck implements ObserverInterface
{
    /** @var Config */
    private $config;

    /** @var SessionReader */
    private $reader;

    /** @var AlertSender */
    private $alertSender;

    /** @var RemoteAddress */
    private $remoteAddress;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        Config $config,
        SessionReader $reader,
        AlertSender $alertSender,
        RemoteAddress $remoteAddress,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->reader = $reader;
        $this->alertSender = $alertSender;
        $this->remoteAddress = $remoteAddress;
        $this->logger = $logger;
    }

    public function execute(Observer $observer)
    {
        try {
            if (!$this->config->isConcurrentAlertEnabled()) {
                return;
            }
            $user = $observer->getEvent()->getData('user');
            if (!$user instanceof DataObject || !$user->getId()) {
                return;
            }
            $currentIp = (string)$this->remoteAddress->getRemoteAddress();
            $otherIps = [];
            foreach ($this->reader->getActiveSessionsForUser((int)$user->getId()) as $row) {
                $ip = (string)$row['ip'];
                if ($this->isSameIp($currentIp, $ip)) {
                    continue;
                }
                $otherIps[$ip] = $ip;
            }
            if (!$otherIps) {
                return;
            }
            $this->alertSender->sendConcurrentLogin(
                (string)$user->getData('username'),
                $currentIp,
                array_values($otherIps),
                $this->reader->isAccountSharingEnabled()
            );
        } catch (\Throwable $e) {
            try {
                $this->logger->error('Two IP addresses check failed: ' . $e->getMessage());
            } catch (\Throwable $ignored) {
                // Never block an admin login.
            }
        }
    }

    /**
     * On Magento 2.4.8 and older the ip column is varchar(15), so a stored IPv6 address is cut.
     * A stored value that is the start of the current address counts as the same address.
     */
    private function isSameIp(string $currentIp, string $storedIp): bool
    {
        if ($storedIp === '' || $currentIp === '') {
            return $storedIp === $currentIp;
        }
        if ($storedIp === $currentIp) {
            return true;
        }
        return strlen($storedIp) >= 15 && strpos($currentIp, $storedIp) === 0;
    }
}
