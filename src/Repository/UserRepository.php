<?php

namespace User\Repository;

use User\Entity\User;
use User\Entity\Regular;
use User\Entity\Teacher;
use User\Entity\UserPremium;
use User\Util\Account;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\EntityRepository;
use Classroom\Entity\UsersLinkGroups;
use Classroom\Entity\UsersRestrictions;
use User\Entity\UserConnectionHistory;

class UserRepository extends EntityRepository
{
    /**
     * Comptes de la liste vittadmin, avec leur fiche et leur profil enseignant : une page triée (admins d'abord)
     * ou, avec une recherche, tous les comptes dont le nom, le prénom, l'e-mail ou l'id la contient.
     *
     * @return list<array{user: User, regular: ?Regular, teacher: ?Teacher}>
     */
    public function adminList(string $search, int $page, int $perPage): array
    {
        $query = $this->getEntityManager()->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u')
            ->leftJoin(Regular::class, 'r', Join::WITH, 'r.user = u');
        if ($search === '') {
            $query->orderBy('r.isAdmin', 'DESC')
                ->addOrderBy('u.id', 'ASC')
                ->setFirstResult(max(0, ($page - 1) * $perPage))
                ->setMaxResults(max(1, $perPage));
        } else {
            $query->where('u.surname LIKE :search OR u.firstname LIKE :search OR r.email LIKE :search OR u.id LIKE :search')
                ->setParameter('search', '%' . addcslashes($search, '%_\\') . '%')
                ->orderBy('u.id', 'ASC');
        }
        $users = $query->getQuery()->getResult();
        $ids = array_map(fn(User $user) => $user->getId(), $users);
        $regulars = [];
        $teachers = [];
        if ($ids !== []) {
            foreach ($this->getEntityManager()->getRepository(Regular::class)->findBy(['user' => $ids]) as $regular) {
                $regulars[$regular->getUser()->getId()] = $regular;
            }
            foreach ($this->getEntityManager()->getRepository(Teacher::class)->findBy(['user' => $ids]) as $teacher) {
                $teachers[$teacher->getUser()->getId()] = $teacher;
            }
        }
        return array_map(fn(User $user) => [
            'user' => $user,
            'regular' => $regulars[$user->getId()] ?? null,
            'teacher' => $teachers[$user->getId()] ?? null,
        ], $users);
    }

    /**
     * Supprime le compte et son profil enseignant (user_teachers n'a pas de clé étrangère) ; la fiche user_regulars
     * suit par la clé étrangère. Faux si le compte n'existe pas.
     */
    public function deleteAccount(int $userId): bool
    {
        return $this->deleteAccounts([$userId]) > 0;
    }

    /**
     * Supprime les comptes et leur fiche enseignant (`user_teachers` n'a pas de clé étrangère) ; les tables
     * liées à `users` en cascade suivent.
     *
     * @param int[] $userIds
     * @return int comptes supprimés
     */
    public function deleteAccounts(array $userIds): int
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        if (!$userIds) {
            return 0;
        }
        return $this->getEntityManager()->wrapInTransaction(function ($entityManager) use ($userIds) {
            $entityManager->createQuery('DELETE FROM ' . Teacher::class . ' t WHERE t.user IN (:ids)')
                ->setParameter('ids', $userIds)
                ->execute();
            return (int) $entityManager->createQuery('DELETE FROM ' . User::class . ' u WHERE u.id IN (:ids)')
                ->setParameter('ids', $userIds)
                ->execute();
        });
    }

    /** Comptes créés depuis la date donnée ; avec $teachersOnly, seulement ceux qui ont un profil enseignant. */
    public function countCreatedSince(\DateTimeInterface $since, bool $teachersOnly = false): int
    {
        $query = $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.insertDate >= :since')
            ->setParameter('since', $since);
        if ($teachersOnly) {
            $query->innerJoin(Teacher::class, 't', Join::WITH, 't.user = u');
        }
        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function getMultipleUsers($array)
    {
        $queryBuilder = $this->getEntityManager()
            ->createQueryBuilder();
        $query = $queryBuilder
            ->select('u')
            ->from(User::class, 'u')
            ->where('u.id IN(' . implode(', ', $array) . ")")
            ->getQuery();
        return $query->getResult();
    }

    public function getNewsLetterMembers()
    {
        $query = $this->getEntityManager()
            ->createQueryBuilder()
            ->select("r.email, u.firstname, u.surname")
            ->from(User::class, 'u')
            ->innerJoin(Regular::class, 'r', Join::ON, 'u.id = r.user')
            ->where('r.newsletter = 1')
            ->getQuery();
        return $query->getResult();
    }


    public function getUsersFromSSO(string $ssoId)
    {
        return $this->createQueryBuilder('u')
            ->innerJoin(Regular::class, 'r', Join::ON, 'r.user = u')
            ->where('r.fromSso like :ssoId')
            ->setParameter('ssoId', '%' . $ssoId . '%')
            ->getQuery()
            ->getResult();
    }

    public function getSamlUsersWithConnectionHistory(
        ?\DateTimeInterface $from = null,
        ?\DateTimeInterface $to = null
    ): array {
        $qb = $this->createQueryBuilder('u')
            ->select('u.id AS userId')
            ->addSelect('uch.id AS logId')
            ->addSelect('uch.timestamp AS ts')
            ->addSelect('uch.device AS device')
            ->addSelect('uch.country AS country')
            ->addSelect('uch.ip AS ip')
            ->addSelect('(CASE WHEN UPPER(r.fromSso) LIKE :student THEN 1 ELSE 0 END) AS isStudentFlag')
            ->addSelect('(CASE WHEN UPPER(r.fromSso) LIKE :other THEN 1 ELSE 0 END) AS isOtherFlag')
            ->innerJoin(Regular::class, 'r', Join::ON, 'r.user = u')
            ->andWhere('r.fromSso LIKE :sso')
            ->leftJoin(UserConnectionHistory::class, 'uch', Join::ON, 'uch.userId = u.id')
            ->setParameter('sso', '%SAML%')
            ->setParameter('student', '%STUDENT%')
            ->setParameter('other', '%OTHER%')
            ->orderBy('u.id', \SortDirection::Ascending)
            ->addOrderBy('uch.timestamp', \SortDirection::Descending);

        if ($from) {
            $qb->andWhere('uch.timestamp >= :from')->setParameter('from', $from);
        }
        if ($to) {
            $qb->andWhere('uch.timestamp < :to')->setParameter('to', $to);
        }

        $rows = $qb->getQuery()->getArrayResult();

        $byUser = [];
        foreach ($rows as $r) {
            $uid = (int) $r['userId'];
            if (!isset($byUser[$uid])) {
                $byUser[$uid] = [
                    'userId' => $uid,
                    'isStudent' => ((int)($r['isStudentFlag'] ?? 0) === 1),
                    'isOther'   => ((int)($r['isOtherFlag'] ?? 0) === 1),
                    'connectionHistory' => [],
                ];
            }

            if ($r['logId'] !== null) {
                $byUser[$uid]['connectionHistory'][] = [
                    'id'        => (int) $r['logId'],
                    'timestamp' => $r['ts'],
                ];
            }
        }

        return array_values($byUser);
    }

    public function findPaginated(int $page = 1, int $perPage = 25, ?string $search = null, $sort = 'id', string $dir = 'asc', array $filters = []): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(200, $perPage));
        $offset  = ($page - 1) * $perPage;

        $now = new \DateTimeImmutable('now');

        $orderable = [
            'id'         => 'u.id',
            'firstname'  => 'u.firstname',
            'surname'    => 'u.surname',
            'email'      => 'r.email',
            'newsletter' => 'r.newsletter',
            'is_active'  => 'r.active',
            'is_admin'   => 'r.isAdmin',
            'isFromSSO'  => 'r.fromSso',
            'teacher'    => '(CASE WHEN t.user IS NULL THEN 0 ELSE 1 END)',

            'premium'        => 'premium',
            'premiumType'    => 'premiumType',
            'premiumBegin'   => 'premiumDateBegin',
            'premiumEnd'     => 'premiumDateEnd',

            'premiumLegacy'   => 'premiumLegacy',
            'premiumPersonal' => 'premiumPersonal',
            'premiumGroup'    => 'premiumGroup',
            'legacyEnd'       => 'legacyDateEnd',
            'personalEnd'     => 'personalDateEnd',
            'groupEnd'        => 'groupDateEnd',

            'groupId'     => 'g.id',
            'groupName'   => 'g.name',
            'groupRights' => 'groupRights',
        ];

        $filterable = [
            'email'      => ['expr' => 'r.email',     'type' => 'string'],
            'email~'     => ['expr' => 'r.email',     'type' => 'like'],
            'firstname'  => ['expr' => 'u.firstname', 'type' => 'string'],
            'firstname~' => ['expr' => 'u.firstname', 'type' => 'like'],
            'surname'    => ['expr' => 'u.surname',   'type' => 'string'],
            'surname~'   => ['expr' => 'u.surname',   'type' => 'like'],

            'newsletter' => ['expr' => 'r.newsletter', 'type' => 'bool'],
            'is_active'  => ['expr' => 'r.active',     'type' => 'bool'],
            'is_admin'   => ['expr' => 'r.isAdmin',    'type' => 'bool'],

            'isFromSSO'         => ['expr' => 'r.fromSso', 'type' => 'string'],
            'isFromSSO~'        => ['expr' => 'r.fromSso', 'type' => 'like'],
            'isFromSSO:null'    => ['expr' => 'r.fromSso', 'type' => 'null'],
            'isFromSSO:notnull' => ['expr' => 'r.fromSso', 'type' => 'notnull'],

            'teacher'    => ['expr' => 't.user', 'type' => 'exists'],

            'premium'    => ['type' => 'existsPremium'],

            'groupId'        => ['expr' => 'g.id', 'type' => 'int'],
            'groupIdIn'      => ['expr' => 'g.id', 'type' => 'in'],
            'groupName'      => ['expr' => 'g.name', 'type' => 'string'],
            'groupName~'     => ['expr' => 'g.name', 'type' => 'like'],
            'hasGroup'       => ['expr' => 'g.id', 'type' => 'exists'],
            'group:null'     => ['expr' => 'g.id', 'type' => 'null'],
            'group:notnull'  => ['expr' => 'g.id', 'type' => 'notnull'],

            'groupRights'    => ['expr' => 'ulg.rights', 'type' => 'int'],
        ];

        $total = (int) $this->createQueryBuilder('u')->select('COUNT(u.id)')->getQuery()->getSingleScalarResult();

        $qb = $this->createQueryBuilder('u')
            ->innerJoin(Regular::class, 'r', Join::ON, 'r.user = u')
            ->leftJoin(Teacher::class,  't', Join::ON, 't.user = u')
            ->leftJoin(UserPremium::class, 'up', Join::ON, 'up.user = u AND (up.dateEnd IS NULL OR up.dateEnd > :now)')
            ->leftJoin(UsersRestrictions::class, 'ur', Join::ON, 'ur.user = u AND ur.dateEnd IS NOT NULL AND ur.dateEnd > :now')
            ->leftJoin(UsersLinkGroups::class, 'ulg', Join::ON, 'ulg.user = u')
            ->leftJoin('ulg.group', 'g')
            ->select("
            u.id         AS id,
            u.firstname  AS firstname,
            u.surname    AS surname,
            r.email      AS email,
            r.newsletter AS newsletter,
            r.active     AS is_active,
            r.isAdmin    AS is_admin,
            r.fromSso    AS isFromSSO,
            r.roles      AS roles,
            (CASE WHEN t.user IS NULL THEN 0 ELSE 1 END) AS teacher,

            MAX(up.dateBegin)     AS legacyDateBegin,
            MAX(up.dateEnd)       AS legacyDateEnd,
            MAX(ur.dateBegin)     AS personalDateBegin,
            MAX(ur.dateEnd)       AS personalDateEnd,
            MAX(g.dateBegin)      AS groupDateBegin,
            MAX(g.dateEnd)        AS groupDateEnd,

            MAX(ulg.rights)       AS groupRights,

            (CASE WHEN COUNT(up.user)        > 0 THEN 1 ELSE 0 END) AS premiumLegacy,
            (CASE WHEN COUNT(DISTINCT ur.id) > 0 THEN 1 ELSE 0 END) AS premiumPersonal,
            (CASE WHEN g.id IS NULL THEN 0 ELSE 1 END)              AS premiumGroup,

            (CASE
                WHEN (COUNT(up.user) > 0 OR COUNT(DISTINCT ur.id) > 0 OR g.id IS NOT NULL)
                THEN 1 ELSE 0
            END) AS premium,

            COALESCE(
                MAX(ur.dateBegin),
                MAX(g.dateBegin),
                MAX(up.dateBegin)
            ) AS premiumDateBegin,
            COALESCE(
                MAX(ur.dateEnd),
                MAX(g.dateEnd),
                MAX(up.dateEnd)
            ) AS premiumDateEnd,

            (CASE
                WHEN (COUNT(DISTINCT ur.id) > 0) THEN 'PersonalPremium'
                WHEN (g.id IS NOT NULL)          THEN 'GroupPremium'
                WHEN (COUNT(up.user) > 0)        THEN 'LegacyPersonalPremium'
                ELSE 'free'
            END) AS premiumType,

            g.id   AS groupId,
            g.name AS groupName
        ")
            ->setParameter('now', $now)
            ->groupBy('u.id, r.email, r.newsletter, r.active, r.isAdmin, r.fromSso, r.roles, t.user, g.id, g.name');

        // Recherche globale
        if ($search !== null && $search !== '') {
            $q = mb_strtolower($search);
            $qb->andWhere('LOWER(u.firstname) LIKE :q OR LOWER(u.surname) LIKE :q OR LOWER(r.email) LIKE :q OR LOWER(g.name) LIKE :q OR LOWER(u.id) LIKE :q OR LOWER(r.fromSso) LIKE :q OR LOWER(r.roles) LIKE :q')
                ->setParameter('q', '%' . $q . '%');
        }

        $i = 0;
        foreach ($filters as $key => $value) {
            $i++;

            if (isset($filterable[$key . ':null']) && ($value === null || $value === 'null')) {
                $qb->andWhere($filterable[$key . ':null']['expr'] . ' IS NULL');
                continue;
            }
            if (isset($filterable[$key . ':notnull']) && $value === 'notnull') {
                $qb->andWhere($filterable[$key . ':notnull']['expr'] . ' IS NOT NULL');
                continue;
            }
            if (!isset($filterable[$key])) {
                continue;
            }

            $meta  = $filterable[$key];
            $param = 'f_' . $i;

            switch ($meta['type']) {
                case 'bool':
                    $qb->andWhere($meta['expr'] . ' = :' . $param)
                        ->setParameter($param, filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ? 1 : 0);
                    break;

                case 'int':
                    $qb->andWhere($meta['expr'] . ' = :' . $param)
                        ->setParameter($param, (int)$value);
                    break;

                case 'in':
                    $vals = is_array($value)
                        ? array_map('intval', $value)
                        : array_map('intval', explode(',', (string) $value));

                    $vals = array_values(
                        array_filter(
                            $vals,
                            function ($v) {
                                return $v !== null;
                            }
                        )
                    );
                    
                    if (!empty($vals)) {
                        $qb->andWhere($meta['expr'] . ' IN (:' . $param . ')')
                            ->setParameter($param, $vals);
                    }
                    break;

                case 'string':
                    $qb->andWhere($meta['expr'] . ' = :' . $param)
                        ->setParameter($param, $value);
                    break;

                case 'like':
                    $qb->andWhere('LOWER(' . $meta['expr'] . ') LIKE :' . $param)
                        ->setParameter($param, '%' . mb_strtolower((string)$value) . '%');
                    break;

                case 'exists':
                    $truthy = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ? true : false;
                    $qb->andWhere($meta['expr'] . ($truthy ? ' IS NOT NULL' : ' IS NULL'));
                    break;

                case 'null':
                    $qb->andWhere($meta['expr'] . ' IS NULL');
                    break;

                case 'notnull':
                    $qb->andWhere($meta['expr'] . ' IS NOT NULL');
                    break;

                case 'existsPremium': {
                        $truthy = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ? true : false;

                        $existsLegacy =
                            'EXISTS (SELECT 1 FROM ' . UserPremium::class . ' up2 ' .
                            ' WHERE up2.user = u AND (up2.dateEnd IS NULL OR up2.dateEnd > :now))';

                        $existsPersonal =
                            'EXISTS (SELECT 1 FROM ' . UsersRestrictions::class . ' ur2 ' .
                            ' WHERE ur2.user = u AND ur2.dateEnd IS NOT NULL AND ur2.dateEnd > :now)';

                        $existsGroup =
                            'EXISTS (SELECT 1 FROM ' . UsersLinkGroups::class . ' ulg2 ' .
                            ' JOIN ulg2.group g2 ' .
                            ' WHERE ulg2.user = u AND (g2.dateEnd IS NULL OR g2.dateEnd > :now))';

                        $cond = '(' . $existsLegacy . ' OR ' . $existsPersonal . ' OR ' . $existsGroup . ')';

                        if ($truthy) {
                            $qb->andWhere($cond);
                        } else {
                            $qb->andWhere('NOT ' . $cond);
                        }
                        break;
                    }
            }
        }

        $qbCount = clone $qb;
        $qbCount->resetDQLPart('select');
        $qbCount->resetDQLPart('orderBy');
        $qbCount->resetDQLPart('groupBy');

        $filtered = (int) $qbCount
            ->select('COUNT(DISTINCT u.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $orders = [];
        if (is_array($sort)) {
            $orders = $sort;
        } elseif (is_string($sort) && strpos($sort, ':') !== false) {
            foreach (explode(',', $sort) as $part) {
                [$f, $d] = array_map('trim', explode(':', $part) + [null, null]);
                if ($f) $orders[] = ['field' => $f, 'dir' => strtolower($d ?? 'asc')];
            }
        } else {
            $orders[] = ['field' => $sort, 'dir' => $dir];
        }

        foreach ($orders as $o) {
            $f = $o['field'] ?? 'id';
            $d = (isset($o['dir']) && strtolower($o['dir']) === 'desc') ? \SortDirection::Descending : \SortDirection::Ascending;
            $expr = $orderable[$f] ?? 'u.id';
            $qb->addOrderBy($expr, $d);
        }
        if (!array_key_exists('id', array_column($orders, 'field', 'field'))) {
            $qb->addOrderBy('u.id', \SortDirection::Ascending);
        }

        $rows = $qb->setFirstResult($offset)->setMaxResults($perPage)->getQuery()->getArrayResult();

        $ids = array_map(
            static function ($r) {
                return (int) $r['id'];
            },
            $rows
        );
        $appMap = [];
        if (!empty($ids)) {
            $conn = $this->getEntityManager()->getConnection();
            $sql  = "
            SELECT ula.user_id AS uid,
                   app.id      AS id,
                   app.name    AS name,
                   app.image   AS image
            FROM classroom_users_link_applications ula
            INNER JOIN classroom_applications app ON app.id = ula.application_id
            WHERE ula.user_id IN (:ids)
        ";
            $stmt = $conn->executeQuery($sql, ['ids' => $ids], ['ids' => \Doctrine\DBAL\ArrayParameterType::INTEGER]);
            while ($r = $stmt->fetchAssociative()) {
                $uid = (int)$r['uid'];
                if (!isset($appMap[$uid])) $appMap[$uid] = [];
                $appMap[$uid][] = [
                    'id'    => (int)$r['id'],
                    'name'  => $r['name'],
                    'image' => $r['image'],
                ];
            }
        }

        foreach ($rows as &$row) {
            $row['applications'] = $appMap[(int)$row['id']] ?? [];

            $row['newsletter'] = (int) ($row['newsletter'] ?? 0);
            $row['is_active']  = (int) ($row['is_active']  ?? 0);
            $row['is_admin']   = (int) ($row['is_admin']   ?? 0);
            $row['teacher']    = ((int)$row['teacher']) === 1;
            $row['roles']      = $row['roles'] ? json_decode($row['roles'], true) : [];

            $premiumLegacy   = ((int)($row['premiumLegacy'] ?? 0)) === 1;
            $premiumPersonal = ((int)($row['premiumPersonal'] ?? 0)) === 1;

            $groupDateEnd = $row['groupDateEnd'] ? new \DateTimeImmutable($row['groupDateEnd']) : null;
            $groupActive  = $row['groupId'] !== null && ($groupDateEnd === null || $groupDateEnd > $now);

            $premiumGroup = $groupActive;
            $premium = $premiumLegacy || $premiumPersonal || $premiumGroup;

            $primaryType = 'free';
            if ($premiumPersonal)      $primaryType = 'PersonalPremium';
            elseif ($premiumGroup)     $primaryType = 'GroupPremium';
            elseif ($premiumLegacy)    $primaryType = 'LegacyPersonalPremium';

            $types = [];
            if ($premiumPersonal) $types[] = 'PersonalPremium';
            if ($premiumGroup)    $types[] = 'GroupPremium';
            if ($premiumLegacy)   $types[] = 'LegacyPersonalPremium';

            $legacyBegin = $row['legacyDateBegin']   ?? null;
            $legacyEnd   = $row['legacyDateEnd']     ?? null;
            $persBegin   = $row['personalDateBegin'] ?? null;
            $persEnd     = $row['personalDateEnd']   ?? null;
            $grpBegin    = $groupActive ? ($row['groupDateBegin'] ?? null) : null;
            $grpEnd      = $groupActive ? ($row['groupDateEnd']   ?? null) : null;

            $premiumDateBegin = $persBegin ?? $grpBegin ?? $legacyBegin ?? null;
            $premiumDateEnd   = $persEnd   ?? $grpEnd   ?? $legacyEnd   ?? null;

            $row['group'] = [
                'id'        => $row['groupId']   ?? null,
                'name'      => $row['groupName'] ?? null,
                'dateBegin' => $row['groupDateBegin'] ?? null,
                'dateEnd'   => $row['groupDateEnd']   ?? null,
                'rights'    => array_key_exists('groupRights', $row) && $row['groupRights'] !== null
                    ? (int) $row['groupRights'] : null,
            ];

            $row['premiumData'] = [
                'active'      => $premium,
                'types'       => $types,
                'primaryType' => $primaryType,
                'dateBegin'   => $premiumDateBegin,
                'dateEnd'     => $premiumDateEnd,
                'legacy' => [
                    'active'    => $premiumLegacy,
                    'dateBegin' => $legacyBegin,
                    'dateEnd'   => $legacyEnd,
                ],
                'personal' => [
                    'active'    => $premiumPersonal,
                    'dateBegin' => $persBegin,
                    'dateEnd'   => $persEnd,
                ],
                'group' => [
                    'active'    => $premiumGroup,
                    'dateBegin' => $row['groupDateBegin'] ?? null,
                    'dateEnd'   => $row['groupDateEnd']   ?? null,
                ],
            ];

            unset(
                $row['premium'],
                $row['premiumLegacy'],
                $row['premiumPersonal'],
                $row['premiumGroup'],
                $row['premiumType'],
                $row['premiumDateBegin'],
                $row['premiumDateEnd'],
                $row['legacyDateBegin'],
                $row['legacyDateEnd'],
                $row['personalDateBegin'],
                $row['personalDateEnd'],
                $row['groupDateBegin'],
                $row['groupDateEnd'],
                $row['groupRights'],
                $row['groupId'],
                $row['groupName']
            );
        }

        return [
            'items'    => $rows,
            'total'    => $total,
            'filtered' => $filtered,
            'page'     => $page,
            'perPage'  => $perPage,
            'sort'     => $orders,
        ];
    }

    public function findAccount(int|string|null $userId): ?Account
    {
        if (!is_numeric($userId) || (int) $userId <= 0) {
            return null;
        }
        $em = $this->getEntityManager();
        $user = $em->find(User::class, (int) $userId);
        if ($user === null) {
            return null;
        }
        return new Account($user, $em->find(Regular::class, $user->getId()), $em->find(Teacher::class, $user->getId()));
    }
}
