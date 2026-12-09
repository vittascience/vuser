<?php

namespace User\Util;

use DateTimeInterface;
use User\Entity\Regular;
use User\Entity\Teacher;
use User\Entity\User;

final class Account implements \JsonSerializable
{
    public function __construct(
        private User $user,
        private ?Regular $regular = null,
        private ?Teacher $teacher = null
    ) {
    }

    public function user(): User
    {
        return $this->user;
    }

    public function regular(): ?Regular
    {
        return $this->regular;
    }

    public function isRegular(): bool
    {
        return $this->regular !== null || $this->teacher !== null;
    }

    public function isTeacher(): bool
    {
        return $this->teacher !== null;
    }

    public function getId(): int
    {
        return $this->user->getId();
    }

    public function getFirstname(): ?string
    {
        return $this->user->getFirstname();
    }

    public function getSurname(): ?string
    {
        return $this->user->getSurname();
    }

    public function getPseudo(): ?string
    {
        return $this->user->getPseudo();
    }

    public function getPassword(): ?string
    {
        return $this->user->getPassword();
    }

    public function getInsertDate(): ?string
    {
        return self::date($this->user->getInsertDate());
    }

    public function getUpdateDate(): ?string
    {
        return self::date($this->user->getUpdateDate());
    }

    public function getPicture(): ?string
    {
        return $this->user->getPicture();
    }

    public function getThumbnailPicture(): string|false
    {
        $picture = $this->getPicture();
        if (!$picture) {
            return false;
        }
        $parts = explode('.', $picture);
        return $parts[0] . '_thumbnail.' . ($parts[1] ?? '');
    }

    public function getTotpSecret(): ?string
    {
        return $this->user->getTotpSecret();
    }

    public function getEmail(): ?string
    {
        return $this->regular?->getEmail();
    }

    public function getBio(): ?string
    {
        return $this->regular?->getBio();
    }

    public function getTelephone(): ?string
    {
        return $this->regular?->getTelephone();
    }

    public function getConfirmToken(): ?string
    {
        return $this->regular?->getConfirmToken();
    }

    public function getPrivateFlag(): ?int
    {
        return self::flag($this->regular?->isPrivateFlag());
    }

    public function getContactFlag(): ?int
    {
        return self::flag($this->regular?->isContactFlag());
    }

    public function getNewsletter(): ?int
    {
        return self::flag($this->regular?->isNewsletter());
    }

    public function getNewMail(): ?string
    {
        return $this->regular?->getNewMail();
    }

    public function getIsActive(): ?int
    {
        return self::flag($this->regular === null ? null : (bool) $this->regular->isActive());
    }

    public function isFromSSO(): ?string
    {
        return $this->regular?->isFromSso();
    }

    public function getSubject(): ?int
    {
        return $this->teacher?->getSubject();
    }

    public function getSchool(): ?string
    {
        return $this->teacher?->getSchool();
    }

    public function getGrade(): ?int
    {
        return $this->teacher?->getGrade();
    }

    public function jsonSerialize(): array
    {
        $public = [
            'id' => $this->getId(),
            'firstname' => $this->getFirstname(),
            'surname' => $this->getSurname(),
        ];
        if ($this->isRegular()) {
            if ($this->getPrivateFlag() !== 0) {
                $public = ['id' => $this->getId(), 'firstname' => $this->getPseudo(), 'surname' => null];
            }
            $public['bio'] = $this->getBio();
        }
        $public['picture'] = $this->getPicture();
        $public['picture_thumbnail'] = $this->getThumbnailPicture();
        if ($this->isRegular()) {
            $public['from_sso'] = $this->isFromSSO();
        }
        if ($this->isTeacher()) {
            $public['teacherData'] = [
                'subject' => $this->getPrivateFlag() ? false : $this->getSubject(),
                'school' => $this->getSchool(),
                'grade' => $this->getGrade(),
            ];
        }
        return $public;
    }

    private static function date(?DateTimeInterface $date): ?string
    {
        return $date?->format('Y-m-d H:i:s');
    }

    private static function flag(?bool $value): ?int
    {
        return $value === null ? null : (int) $value;
    }
}
