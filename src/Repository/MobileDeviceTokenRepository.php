<?php

namespace User\Repository;

use Doctrine\ORM\EntityRepository;
use User\Entity\MobileDeviceToken;

/** @extends EntityRepository<MobileDeviceToken> */
class MobileDeviceTokenRepository extends EntityRepository
{
    /** Un jeton par appareil : une nouvelle connexion sur l'appareil remplace seulement le sien. */
    public function issue(int $userId, string $deviceId, ?string $deviceName, ?string $platform): string
    {
        $token = bin2hex(random_bytes(32));
        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT INTO mobile_device_tokens (user_ref, token, device_id, device_name, platform, date_inserted, last_used_at, revoked_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW(), NULL)
             ON DUPLICATE KEY UPDATE token = VALUES(token), device_name = VALUES(device_name), platform = VALUES(platform), last_used_at = NOW(), revoked_at = NULL',
            [$userId, $token, $deviceId, $deviceName, $platform]
        );
        return $token;
    }

    /** Compte propriétaire d'un jeton non révoqué (null sinon) ; la date de dernier usage est mise à jour. */
    public function ownerOf(string $token): ?int
    {
        $row = $this->createQueryBuilder('d')
            ->select('d.id, IDENTITY(d.userRef) AS user')
            ->where('d.token = :token AND d.revokedAt IS NULL')
            ->setParameter('token', $token)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        if ($row === null) {
            return null;
        }
        $this->getEntityManager()->getConnection()->executeStatement('UPDATE mobile_device_tokens SET last_used_at = NOW() WHERE id = ?', [$row['id']]);
        return (int) $row['user'];
    }

    public function revoke(int $userId, string $token): int
    {
        return $this->getEntityManager()->getConnection()->executeStatement(
            'UPDATE mobile_device_tokens SET revoked_at = NOW() WHERE user_ref = ? AND token = ? AND revoked_at IS NULL',
            [$userId, $token]
        );
    }

    /** Au changement de mot de passe ou d'e-mail. */
    public function revokeAll(int $userId): int
    {
        return $this->getEntityManager()->getConnection()->executeStatement(
            'UPDATE mobile_device_tokens SET revoked_at = NOW() WHERE user_ref = ? AND revoked_at IS NULL',
            [$userId]
        );
    }
}
