<?php

namespace User\Repository;

use Doctrine\ORM\EntityRepository;
use User\Entity\UserLoginAttempt;

/** @extends EntityRepository<UserLoginAttempt> */
class UserLoginAttemptRepository extends EntityRepository
{
    /** @return array{count:int, canNotLoginBefore:int}|null échecs comptés pour la clé et fin d'attente du dernier */
    public function lockState(string $key): ?array
    {
        $row = $this->createQueryBuilder('a')
            ->select('COUNT(a.id) AS total, MAX(a.canNotLoginBefore) AS notBefore')
            ->where('a.email = :key')
            ->setParameter('key', $key)
            ->getQuery()
            ->getSingleResult();
        $count = (int) $row['total'];
        return $count > 0 ? ['count' => $count, 'canNotLoginBefore' => (int) $row['notBefore']] : null;
    }

    public function record(string $key, int $now, int $canNotLoginBefore): void
    {
        $this->getEntityManager()->getConnection()->insert('users_login_attempts', [
            'email' => $key,
            'registration_time' => $now,
            'can_not_login_before' => $canNotLoginBefore,
        ]);
    }

    public function clear(string $key): int
    {
        return $this->createQueryBuilder('a')
            ->delete()
            ->where('a.email = :key')
            ->setParameter('key', $key)
            ->getQuery()
            ->execute();
    }
}
