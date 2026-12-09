<?php

namespace User\Repository;

use User\Entity\UserPremium;

/** Hérite de UserRepository, le dépôt d'origine de UserPremium : ses méthodes restent disponibles. */
class UserPremiumRepository extends UserRepository
{
    /** Premium « historique » (table user_premium) en cours : commencé, et sans fin ou fin à venir. */
    public function isActive(int|string|null $userId): bool
    {
        if (!$userId) {
            return false;
        }
        return (bool) $this->createQueryBuilder('p')
            ->select('COUNT(p.user)')
            ->where('p.user = :user')
            ->andWhere('p.dateBegin IS NULL OR p.dateBegin < :now')
            ->andWhere('p.dateEnd IS NULL OR p.dateEnd > :now')
            ->setParameter('user', (int) $userId)
            ->setParameter('now', new \DateTime())
            ->getQuery()
            ->getSingleScalarResult();
    }
}
