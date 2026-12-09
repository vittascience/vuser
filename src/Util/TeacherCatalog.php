<?php

namespace User\Util;

/** Niveaux et matières des enseignants, lus dans les traductions du site (clés « teachersEntity.* »). */
final class TeacherCatalog
{
    private const GRADES = [1 => 'firstGrades', 2 => 'secondGrades', 3 => 'thirdGrades', 4 => 'fourthGrades'];
    private const SUBJECTS = [1 => 'firstGradeSubjects', 2 => 'secondGradeSubjects', 3 => 'thirdGradeSubjects', 4 => 'thirdGradeSubjectsBis', 5 => 'fourthGradeSubjects'];

    private \Closure $translate;
    private array $lists = [];

    /** @param callable(string): ?array $translate */
    public function __construct(callable $translate)
    {
        $this->translate = \Closure::fromCallable($translate);
    }

    public function mainGrades(): array
    {
        return $this->list('mainGrades');
    }

    public function allGrades(): array
    {
        return $this->list('allGrades');
    }

    public function gradesOf($teacherGrade): array
    {
        $key = self::GRADES[$this->index($teacherGrade)] ?? null;
        return $key ? $this->list($key) : [];
    }

    public function subjectsOf($teacherGrade): array
    {
        $key = self::SUBJECTS[$this->index($teacherGrade)] ?? null;
        return $key ? $this->list($key) : [];
    }

    /** @return array<int, array> matières indexées par niveau de l'enseignant */
    public function subjectsByGrade(): array
    {
        return array_map(fn(string $key) => $this->list($key), self::SUBJECTS);
    }

    public function isValidGrade($grade): bool
    {
        return (is_int($grade) || is_string($grade)) && array_key_exists($grade, $this->mainGrades());
    }

    public function isValidSubject($grade, $subject): bool
    {
        return (is_int($subject) || is_string($subject)) && array_key_exists($subject, $this->subjectsOf($grade));
    }

    private function index($teacherGrade): int
    {
        return is_int($teacherGrade) || (is_string($teacherGrade) && ctype_digit($teacherGrade)) ? (int) $teacherGrade : 0;
    }

    private function list(string $key): array
    {
        return $this->lists[$key] ??= (($this->translate)('teachersEntity.' . $key) ?? []);
    }
}
