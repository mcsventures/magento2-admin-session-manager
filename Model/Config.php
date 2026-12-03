<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Admin sessions are not tied to a store view, so every value is read at default scope.
 */
class Config
{
    private const PREFIX = 'mconnect_admin_session_manager/';
    private const XML_PATH_GENERAL_EMAIL = 'trans_email/ident_general/email';

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isPageEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'general/enabled');
    }

    public function isCliEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'cli/enabled');
    }

    public function isConcurrentAlertEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'concurrent_alert/enabled');
    }

    public function getSenderIdentity(): string
    {
        $value = trim((string)$this->scopeConfig->getValue(self::PREFIX . 'concurrent_alert/sender'));
        return $value !== '' ? $value : 'general';
    }

    /**
     * @return string[]
     */
    public function getRecipients(): array
    {
        $result = [];
        $raw = (string)$this->scopeConfig->getValue(self::PREFIX . 'concurrent_alert/recipients');
        foreach (explode(',', $raw) as $email) {
            $email = trim($email);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $result[] = $email;
            }
        }
        if (!$result) {
            $fallback = trim((string)$this->scopeConfig->getValue(self::XML_PATH_GENERAL_EMAIL));
            if ($fallback !== '' && filter_var($fallback, FILTER_VALIDATE_EMAIL)) {
                $result[] = $fallback;
            }
        }
        return array_values(array_unique($result));
    }
}
