<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Model;

use Magento\Backend\App\Area\FrontNameResolver;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\Store;
use Psr\Log\LoggerInterface;

class AlertSender
{
    public const TEMPLATE_CONCURRENT = 'mconnect_admin_session_manager_concurrent';

    /** @var TransportBuilder */
    private $transportBuilder;

    /** @var Config */
    private $config;

    /** @var TimezoneInterface */
    private $timezone;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        TransportBuilder $transportBuilder,
        Config $config,
        TimezoneInterface $timezone,
        LoggerInterface $logger
    ) {
        $this->transportBuilder = $transportBuilder;
        $this->config = $config;
        $this->timezone = $timezone;
        $this->logger = $logger;
    }

    /**
     * @param string[] $otherIps
     */
    public function sendConcurrentLogin(string $username, string $newIp, array $otherIps, bool $sharingEnabled): bool
    {
        $recipients = $this->config->getRecipients();
        if (!$recipients) {
            $this->logger->warning('No alert recipient configured and no General Contact email set');
            return false;
        }

        $next = $sharingEnabled
            ? 'Admin Account Sharing is on, so the other sessions stay signed in. End them under System > Permissions > Active Sessions if they are not yours.'
            : 'Admin Account Sharing is off, so Magento ends the older sessions of this user right after this login.';

        try {
            $this->transportBuilder
                ->setTemplateIdentifier(self::TEMPLATE_CONCURRENT)
                ->setTemplateOptions([
                    'area' => FrontNameResolver::AREA_CODE,
                    'store' => Store::DEFAULT_STORE_ID,
                ])
                ->setTemplateVars([
                    'username' => $username,
                    'new_ip' => $newIp !== '' ? $newIp : '(unknown)',
                    'other_ips' => implode(', ', $otherIps),
                    'time' => $this->formatStoreTime(),
                    'next_step' => $next,
                ])
                ->setFromByScope($this->config->getSenderIdentity(), Store::DEFAULT_STORE_ID);
            foreach ($recipients as $email) {
                $this->transportBuilder->addTo($email);
            }
            $this->transportBuilder->getTransport()->sendMessage();
            $this->logger->info('Two IP addresses alert sent', [
                'username' => $username,
                'new_ip' => $newIp,
                'other_ips' => implode(',', $otherIps),
                'to' => implode(',', $recipients),
            ]);
            return true;
        } catch (\Throwable $e) {
            $this->logger->error('Two IP addresses alert failed: ' . $e->getMessage());
            return false;
        }
    }

    private function formatStoreTime(): string
    {
        try {
            $date = new \DateTime('now', new \DateTimeZone('UTC'));
            $zone = (string)$this->timezone->getConfigTimezone();
            if ($zone !== '') {
                $date->setTimezone(new \DateTimeZone($zone));
            }
            return $date->format('Y-m-d H:i:s T');
        } catch (\Throwable $e) {
            return gmdate('Y-m-d H:i:s') . ' UTC';
        }
    }
}
