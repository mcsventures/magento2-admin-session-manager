<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\ViewModel;

use Magento\Backend\Model\Auth\Session as AuthSession;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mconnect\AdminSessionManager\Model\Config;
use Mconnect\AdminSessionManager\Model\SessionReader;

class Sessions implements ArgumentInterface
{
    public const PAGE_SIZE = 50;

    /** @var SessionReader */
    private $reader;

    /** @var Config */
    private $config;

    /** @var RequestInterface */
    private $request;

    /** @var UrlInterface */
    private $urlBuilder;

    /** @var TimezoneInterface */
    private $timezone;

    /** @var AuthSession */
    private $authSession;

    /** @var AuthorizationInterface */
    private $authorization;

    /** @var int|null */
    private $total;

    /** @var string|null */
    private $cutoff;

    public function __construct(
        SessionReader $reader,
        Config $config,
        RequestInterface $request,
        UrlInterface $urlBuilder,
        TimezoneInterface $timezone,
        AuthSession $authSession,
        AuthorizationInterface $authorization
    ) {
        $this->reader = $reader;
        $this->config = $config;
        $this->request = $request;
        $this->urlBuilder = $urlBuilder;
        $this->timezone = $timezone;
        $this->authSession = $authSession;
        $this->authorization = $authorization;
    }

    public function isEnabled(): bool
    {
        return $this->config->isPageEnabled();
    }

    public function canEnd(): bool
    {
        return $this->isEnabled() && $this->authorization->isAllowed('Mconnect_AdminSessionManager::end');
    }

    public function getState(): string
    {
        $value = (string)$this->request->getParam('state', SessionReader::STATE_ACTIVE);
        $allowed = [SessionReader::STATE_ACTIVE, SessionReader::STATE_ENDED, SessionReader::STATE_ALL];
        return in_array($value, $allowed, true) ? $value : SessionReader::STATE_ACTIVE;
    }

    public function getUsernameFilter(): string
    {
        return substr(trim((string)$this->request->getParam('username', '')), 0, 40);
    }

    public function getTotal(): int
    {
        if ($this->total === null) {
            $this->total = $this->reader->count($this->getState(), $this->getUsernameFilter());
        }
        return $this->total;
    }

    public function getLastPage(): int
    {
        return max(1, (int)ceil($this->getTotal() / self::PAGE_SIZE));
    }

    public function getCurrentPage(): int
    {
        $page = (int)$this->request->getParam('p', 1);
        if ($page < 1) {
            return 1;
        }
        return min($page, $this->getLastPage());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRows(): array
    {
        if (!$this->getTotal()) {
            return [];
        }
        return $this->reader->fetchPage(
            $this->getState(),
            $this->getUsernameFilter(),
            $this->getCurrentPage(),
            self::PAGE_SIZE
        );
    }

    /**
     * @return array<int, int>
     */
    public function getActiveIpCountByUser(): array
    {
        return $this->reader->getActiveIpCountByUser();
    }

    public function getCurrentSessionId(): int
    {
        return (int)$this->authSession->getAdminSessionInfoId();
    }

    public function getCurrentUserId(): int
    {
        $user = $this->authSession->getUser();
        return $user ? (int)$user->getId() : 0;
    }

    public function isActive(array $row): bool
    {
        return (int)$row['status'] === 1 && (string)$row['updated_at'] > $this->getCutoff();
    }

    public function getStatusLabel(array $row): string
    {
        return $this->reader->getStatusLabel((int)$row['status'], (string)$row['updated_at'], $this->getCutoff());
    }

    public function isAccountSharingEnabled(): bool
    {
        return $this->reader->isAccountSharingEnabled();
    }

    public function getLifetimeMinutes(): int
    {
        return (int)round($this->reader->getLifetime() / 60);
    }

    public function getPageUrl(int $page, ?string $state = null, ?string $username = null): string
    {
        $params = ['p' => $page, 'state' => $state === null ? $this->getState() : $state];
        $username = $username === null ? $this->getUsernameFilter() : $username;
        if ($username !== '') {
            $params['username'] = $username;
        }
        return $this->urlBuilder->getUrl('mconnect_adminsessions/session/index', ['_query' => $params]);
    }

    public function getIndexUrl(): string
    {
        return $this->urlBuilder->getUrl('mconnect_adminsessions/session/index');
    }

    public function getActionUrl(string $action): string
    {
        return $this->urlBuilder->getUrl('mconnect_adminsessions/session/' . $action);
    }

    public function getConfigUrl(): string
    {
        return $this->urlBuilder->getUrl('adminhtml/system_config/edit', ['section' => 'admin']);
    }

    public function formatDate(?string $utc): string
    {
        if (!$utc) {
            return '';
        }
        try {
            return (string)$this->timezone->formatDateTime(
                new \DateTime($utc, new \DateTimeZone('UTC')),
                \IntlDateFormatter::MEDIUM,
                \IntlDateFormatter::MEDIUM
            );
        } catch (\Throwable $e) {
            return $utc . ' UTC';
        }
    }

    private function getCutoff(): string
    {
        if ($this->cutoff === null) {
            $this->cutoff = $this->reader->getCutoff();
        }
        return $this->cutoff;
    }
}
