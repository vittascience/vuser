<?php

namespace User\Repository;

use Doctrine\ORM\EntityRepository;
use User\Entity\School;

/** @extends EntityRepository<School> */
class SchoolRepository extends EntityRepository
{
    private const TYPES_BY_GRADE = [
        1 => "Ecole",
        2 => "Collège",
        3 => "Lycée",
    ];

    /**
     * Suggestions « nom - commune » pour l'autocomplétion : établissements du niveau dont le nom ou la commune
     * contient un des mots, ceux qui contiennent le plus de mots d'abord.
     *
     * @return array<array{name:string}>
     */
    public function suggest(string $phrase, int $grade): array
    {
        $type = self::TYPES_BY_GRADE[$grade] ?? null;
        $words = array_values(array_filter(explode(" ", $phrase, 10), fn($word) => $word !== ''));
        if ($type === null || empty($words)) {
            return [];
        }

        $labels = [];
        foreach ($words as $word) {
            $schools = $this->createQueryBuilder('s')
                ->where('s.name LIKE :word OR s.address3 LIKE :word')
                ->andWhere('s.type LIKE :type')
                ->setParameter('word', '%' . $word . '%')
                ->setParameter('type', '%' . $type . '%')
                ->setMaxResults(100)
                ->getQuery()
                ->getResult();
            foreach ($schools as $school) {
                $labels[] = $school->label();
            }
        }
        $labels = array_values(array_unique($labels));

        $matches = [];
        foreach ($labels as $key => $label) {
            $matches[$key] = count(array_filter($words, fn($word) => mb_stripos($label, $word) !== false));
        }
        arsort($matches, SORT_NUMERIC);

        return array_map(fn($key) => ["name" => $labels[$key]], array_keys($matches));
    }
}
