<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Model;

use Magento\Security\Model\AdminSessionInfo;
use Magento\Security\Model\ResourceModel\AdminSessionInfo as AdminSessionInfoResource;
use Psr\Log\LoggerInterface;

/**
 * Ends admin sessions the same way core does: the row in admin_user_session gets status
 * LOGGED_OUT_MANUALLY (3). Magento\Security\Model\Plugin\AuthSession::aroundProlong() then
 * destroys that browser session on its next admin request.
 */
class SessionTerminator
{
    /** @var AdminSessionInfoResource */
    private $resource;

    /** @var SessionReader */
    private $reader;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        AdminSessionInfoResource $resource,
        SessionReader $reader,
        LoggerInterface $logger
    ) {
        $this->resource = $resource;
        $this->reader = $reader;
        $this->logger = $logger;
    }

    /**
     * Ends one session. Returns false when the row does not exist, is already ended or is protected.
     */
    public function endSession(int $sessionId, int $protectedSessionId, string $actor): bool
    {
        if ($sessionId <= 0 || $sessionId === $protectedSessionId) {
            return false;
        }
        $row = $this->reader->getSession($sessionId);
        $affected = (int)$this->resource->getConnection()->update(
            $this->resource->getMainTable(),
            ['status' => AdminSessionInfo::LOGGED_OUT_MANUALLY],
            [
                'id = ?' => $sessionId,
                'status = ?' => AdminSessionInfo::LOGGED_IN,
            ]
        );
        if ($affected > 0) {
            $this->logger->info('Admin session ended', [
                'by' => $actor,
                'session_id' => $sessionId,
                'user' => $row ? (string)$row['username'] : '',
                'ip' => $row ? (string)$row['ip'] : '',
            ]);
        }
        return $affected > 0;
    }

    /**
     * Ends every open session of one admin user, except the listed session ids.
     *
     * @param int[] $excludeSessionIds
     */
    public function endUserSessions(int $userId, array $excludeSessionIds, string $actor): int
    {
        if ($userId <= 0) {
            return 0;
        }
        $exclude = $this->cleanIds($excludeSessionIds);
        $affected = (int)$this->resource->updateStatusByUserId(
            AdminSessionInfo::LOGGED_OUT_MANUALLY,
            $userId,
            [AdminSessionInfo::LOGGED_IN],
            $exclude
        );
        if ($affected > 0) {
            $this->logger->info('All sessions of an admin user ended', [
                'by' => $actor,
                'user' => $this->reader->getUsernameById($userId),
                'user_id' => $userId,
                'sessions' => $affected,
                'kept' => implode(',', $exclude),
            ]);
        }
        return $affected;
    }

    /**
     * Ends every open admin session, except the listed session ids.
     *
     * @param int[] $excludeSessionIds
     */
    public function endAllSessions(array $excludeSessionIds, string $actor): int
    {
        $exclude = $this->cleanIds($excludeSessionIds);
        $total = 0;
        foreach ($this->reader->getUserIdsWithOpenSessions() as $userId) {
            $total += (int)$this->resource->updateStatusByUserId(
                AdminSessionInfo::LOGGED_OUT_MANUALLY,
                $userId,
                [AdminSessionInfo::LOGGED_IN],
                $exclude
            );
        }
        $this->logger->info('All admin sessions ended', [
            'by' => $actor,
            'sessions' => $total,
            'kept' => implode(',', $exclude),
        ]);
        return $total;
    }

    /**
     * @param array<int|string> $ids
     * @return int[]
     */
    private function cleanIds(array $ids): array
    {
        $result = [];
        foreach ($ids as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $result[] = $id;
            }
        }
        return array_values(array_unique($result));
    }
}
