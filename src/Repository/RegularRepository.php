<?php

namespace User\Repository;

use User\Entity\Regular;
use User\Entity\User;

/** Hérite de UserRepository, le dépôt d'origine de Regular : ses méthodes restent disponibles. */
class RegularRepository extends UserRepository
{
    public function findOneByEmail(string $email): ?Regular
    {
        return $email === '' ? null : $this->findOneBy(['email' => $email]);
    }

    /** Compte à confirmer par le lien envoyé à l'inscription. */
    public function findOneToConfirm(string $token, string $email): ?Regular
    {
        return $token === '' || $email === '' ? null : $this->findOneBy(['confirmToken' => $token, 'email' => $email]);
    }

    /**
     * Crée un compte (users et user_regulars), inactif et sans droit ; il est écrit au prochain flush().
     */
    public function createAccount(string $firstname, string $surname, string $email, string $passwordHash, string $pseudo, ?string $picture = null): Regular
    {
        $user = new User();
        $user->setFirstname($firstname);
        $user->setSurname($surname);
        $user->setPassword($passwordHash);
        $user->setPseudo($pseudo);
        $user->setPicture($picture);
        $user->setUpdateDate($user->getInsertDate());
        $regular = new Regular($user, $email);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->persist($regular);
        return $regular;
    }

    /**
     * Nombre de comptes par fournisseur SSO.
     *
     * @return array<string, int>
     */
    public function countBySso(): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.fromSso AS sso, COUNT(r.email) AS total')
            ->where('r.fromSso IS NOT NULL')
            ->groupBy('r.fromSso')
            ->getQuery()
            ->getArrayResult();
        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['sso']] = (int) $row['total'];
        }
        return $counts;
    }

    /** Le compte est-il administrateur ? Faux pour un id vide, inconnu ou un compte sans fiche. */
    public function isAdmin(int|string|null $userId): bool
    {
        $account = $this->account($userId);
        return $account !== null && $account->getIsAdmin();
    }

    public function hasRole(int|string|null $userId, string $role): bool
    {
        return (bool) $this->account($userId)?->hasRole($role);
    }

    /** Le compte est-il administrateur ou a-t-il l'un des rôles donnés ? */
    public function isAdminOrHasRole(int|string|null $userId, string ...$roles): bool
    {
        $account = $this->account($userId);
        if ($account === null) {
            return false;
        }
        return $account->getIsAdmin() || array_filter($roles, fn(string $role) => $account->hasRole($role)) !== [];
    }

    /** @return string[] adresses qui commencent par $prefix */
    public function emailsStartingWith(string $prefix, int $limit): array
    {
        return array_column($this->createQueryBuilder('r')
            ->select('r.email')
            ->where("r.email LIKE :prefix ESCAPE '!'")
            ->setParameter('prefix', self::likePrefix($prefix))
            ->orderBy('r.email', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getScalarResult(), 'email');
    }

    /** @return string[] adresses des comptes dont le nom ou le prénom commence par $prefix, les plus récents d'abord */
    public function emailsByNameStartingWith(string $prefix, int $limit): array
    {
        return array_column($this->createQueryBuilder('r')
            ->select('r.email')
            ->innerJoin('r.user', 'u')
            ->where("u.surname LIKE :prefix ESCAPE '!' OR u.firstname LIKE :prefix ESCAPE '!'")
            ->setParameter('prefix', self::likePrefix($prefix))
            ->orderBy('u.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getScalarResult(), 'email');
    }

    private static function likePrefix(string $value): string
    {
        return preg_replace('/[!%_]/', '!$0', $value) . '%';
    }

    /** Prépare le changement d'adresse : nouvelle adresse en attente et jeton de confirmation, rendu pour le lien du mail. */
    public function startMailChange(int $userId, string $newMail): string
    {
        $token = bin2hex(random_bytes(64));
        $this->createQueryBuilder('r')
            ->update()
            ->set('r.confirmToken', ':token')
            ->set('r.newMail', ':mail')
            ->where('r.user = :id')
            ->setParameter('token', $token)
            ->setParameter('mail', $newMail)
            ->setParameter('id', $userId)
            ->getQuery()
            ->execute();
        return $token;
    }

    private function account(int|string|null $userId): ?Regular
    {
        return is_numeric($userId) && (int) $userId > 0 ? $this->find((int) $userId) : null;
    }
}
