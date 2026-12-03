<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Model;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Security\Model\AdminSessionInfo;
use Magento\Security\Model\ConfigInterface;
use Magento\Security\Model\ResourceModel\AdminSessionInfo as AdminSessionInfoResource;

/**
 * Read-only queries on Magento's own admin_user_session table (module Magento_Security).
 */
class SessionReader
{
    public const STATE_ACTIVE = 'active';
    public const STATE_ENDED = 'ended';
    public const STATE_ALL = 'all';

    private const DEFAULT_LIFETIME = 900;

    /** @var AdminSessionInfoResource */
    private $resource;

    /** @var ConfigInterface */
    private $securityConfig;

    /** @var DateTime */
    private $dateTime;

    public function __construct(
        AdminSessionInfoResource $resource,
        ConfigInterface $securityConfig,
        DateTime $dateTime
    ) {
        $this->resource = $resource;
        $this->securityConfig = $securityConfig;
        $this->dateTime = $dateTime;
    }

    /**
     * Admin session lifetime in seconds (admin/security/session_lifetime).
     */
    public function getLifetime(): int
    {
        $lifetime = (int)$this->securityConfig->getAdminSessionLifetime();
        return $lifetime > 0 ? $lifetime : self::DEFAULT_LIFETIME;
    }

    public function isAccountSharingEnabled(): bool
    {
        return (bool)$this->securityConfig->isAdminAccountSharingEnabled();
    }

    /**
     * Sessions with updated_at after this UTC time and status LOGGED_IN are still valid.
     */
    public function getCutoff(): string
    {
        return (string)$this->dateTime->gmtDate('Y-m-d H:i:s', $this->dateTime->gmtTimestamp() - $this->getLifetime());
    }

    /**
     * Counts sessions for the grid.
     */
    public function count(string $state, string $username = ''): int
    {
        $select = $this->buildSelect($state, $username);
        $select->reset(Select::COLUMNS);
        $select->reset(Select::ORDER);
        $select->columns(['cnt' => new Expression('COUNT(*)')]);
        return (int)$this->getConnection()->fetchOne($select);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchPage(string $state, string $username, int $page, int $pageSize): array
    {
        $select = $this->buildSelect($state, $username);
        $select->limitPage(max(1, $page), max(1, $pageSize));
        return $this->getConnection()->fetchAll($select);
    }

    /**
     * Number of different IP addresses each user has active sessions from.
     *
     * @return array<int, int> user_id => count
     */
    public function getActiveIpCountByUser(): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from(
                $this->resource->getMainTable(),
                ['user_id', 'ips' => new Expression('COUNT(DISTINCT ip)')]
            )
            ->where('status = ?', AdminSessionInfo::LOGGED_IN)
            ->where('updated_at > ?', $this->getCutoff())
            ->where('user_id IS NOT NULL')
            ->group('user_id');
        $result = [];
        foreach ($connection->fetchPairs($select) as $userId => $ips) {
            $result[(int)$userId] = (int)$ips;
        }
        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveSessionsForUser(int $userId): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->resource->getMainTable(), ['id', 'ip', 'created_at', 'updated_at'])
            ->where('user_id = ?', $userId)
            ->where('status = ?', AdminSessionInfo::LOGGED_IN)
            ->where('updated_at > ?', $this->getCutoff());
        return $connection->fetchAll($select);
    }

    /**
     * Users that have at least one row still marked LOGGED_IN (expired or not).
     *
     * @return int[]
     */
    public function getUserIdsWithOpenSessions(): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->distinct(true)
            ->from($this->resource->getMainTable(), ['user_id'])
            ->where('status = ?', AdminSessionInfo::LOGGED_IN)
            ->where('user_id IS NOT NULL');
        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getSession(int $id): ?array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from(['main_table' => $this->resource->getMainTable()])
            ->joinLeft(
                ['u' => $this->resource->getTable('admin_user')],
                'u.user_id = main_table.user_id',
                ['username']
            )
            ->where('main_table.id = ?', $id);
        $row = $connection->fetchRow($select);
        return $row ?: null;
    }

    public function getUserIdByUsername(string $username): ?int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTable('admin_user'), ['user_id'])
            ->where('username = ?', $username);
        $id = $connection->fetchOne($select);
        return $id === false || $id === null ? null : (int)$id;
    }

    public function getUsernameById(int $userId): string
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTable('admin_user'), ['username'])
            ->where('user_id = ?', $userId);
        return (string)$connection->fetchOne($select);
    }

    /**
     * Human readable status for a row of admin_user_session.
     */
    public function getStatusLabel(int $status, ?string $updatedAt, ?string $cutoff = null): string
    {
        $cutoff = $cutoff === null ? $this->getCutoff() : $cutoff;
        switch ($status) {
            case AdminSessionInfo::LOGGED_IN:
                return ((string)$updatedAt > $cutoff) ? 'Active' : 'Expired';
            case AdminSessionInfo::LOGGED_OUT:
                return 'Signed out';
            case AdminSessionInfo::LOGGED_OUT_BY_LOGIN:
                return 'Ended by a new login';
            case AdminSessionInfo::LOGGED_OUT_MANUALLY:
                return 'Ended by an admin';
            default:
                return 'Unknown (' . $status . ')';
        }
    }

    private function buildSelect(string $state, string $username): Select
    {
        $connection = $this->getConnection();
        $cutoff = $this->getCutoff();
        $select = $connection->select()
            ->from(
                ['main_table' => $this->resource->getMainTable()],
                ['id', 'user_id', 'status', 'created_at', 'updated_at', 'ip']
            )
            ->joinLeft(
                ['u' => $this->resource->getTable('admin_user')],
                'u.user_id = main_table.user_id',
                ['username', 'firstname', 'lastname', 'is_active']
            );

        if ($state === self::STATE_ACTIVE) {
            $select->where('main_table.status = ?', AdminSessionInfo::LOGGED_IN)
                ->where('main_table.updated_at > ?', $cutoff);
        } elseif ($state === self::STATE_ENDED) {
            $select->where(
                $connection->quoteInto('main_table.status <> ?', AdminSessionInfo::LOGGED_IN)
                . ' OR '
                . $connection->quoteInto('main_table.updated_at <= ?', $cutoff)
            );
        }

        $username = trim($username);
        if ($username !== '') {
            $select->where('u.username LIKE ?', '%' . $this->escapeLike($username) . '%');
        }

        $select->order('main_table.updated_at DESC')->order('main_table.id DESC');
        return $select;
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    private function getConnection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }
}
