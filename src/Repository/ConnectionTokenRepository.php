<?php

namespace User\Repository;

use Doctrine\ORM\EntityRepository;
use User\Entity\ConnectionToken;

/** @extends EntityRepository<ConnectionToken> */
class ConnectionTokenRepository extends EntityRepository
{
    /** Dernier jeton du compte : il sert aussi de secret CSRF des formulaires du profil. */
    public function tokenOf(int $userId): ?string
    {
        $token = $this->createQueryBuilder('t')
            ->select('t.token')
            ->where('t.userRef = :user')
            ->setParameter('user', $userId)
            ->orderBy('t.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        return $token !== null && $token['token'] !== null ? (string) $token['token'] : null;
    }

    /** @return array<string, mixed>|false ligne brute de `connection_tokens` du compte, comme l'ancien getToken() */
    public function rowOf(int $userId): array|false
    {
        return $this->getEntityManager()->getConnection()->fetchAssociative('SELECT * FROM connection_tokens WHERE user_ref = ?', [$userId]);
    }

    public function isActive(int $userId, string $token): bool
    {
        return (bool) $this->createQueryBuilder('t')
            ->select('1')
            ->where('t.userRef = :user AND t.token = :token AND t.isExpired = false')
            ->setParameter('user', $userId)
            ->setParameter('token', $token)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** Ajoute un jeton sans fermer les autres sessions du compte (élèves connectés sur plusieurs postes). */
    public function add(int $userId, string $token): void
    {
        $this->getEntityManager()->getConnection()->insert('connection_tokens', ['token' => $token, 'user_ref' => $userId]);
    }

    /** Remplace le jeton du compte par un nouveau. */
    public function renew(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $this->getEntityManager()->getConnection()->transactional(function ($connection) use ($userId, $token) {
            $connection->delete('connection_tokens', ['user_ref' => $userId]);
            $connection->insert('connection_tokens', ['token' => $token, 'user_ref' => $userId]);
        });
        return $token;
    }

    public function expire(int $userId, string $token): int
    {
        return $this->createQueryBuilder('t')
            ->update()
            ->set('t.isExpired', 'true')
            ->where('t.userRef = :user AND t.token = :token')
            ->setParameter('user', $userId)
            ->setParameter('token', $token)
            ->getQuery()
            ->execute();
    }
}
