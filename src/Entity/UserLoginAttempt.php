<?php

namespace User\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Échec de connexion (ou de saisie d'un secret) compté pour une clé : e-mail, pseudo d'élève ou action sensible. */
#[ORM\Table(name: 'users_login_attempts')]
#[ORM\Entity(repositoryClass: \User\Repository\UserLoginAttemptRepository::class)]
class UserLoginAttempt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'email', type: 'string', length: 255)]
    private string $email;

    #[ORM\Column(name: 'registration_time', type: 'integer', nullable: true)]
    private ?int $registrationTime;

    #[ORM\Column(name: 'can_not_login_before', type: 'integer', nullable: true)]
    private ?int $canNotLoginBefore;

    public function __construct(string $email, int $registrationTime, int $canNotLoginBefore)
    {
        $this->email = $email;
        $this->registrationTime = $registrationTime;
        $this->canNotLoginBefore = $canNotLoginBefore;
    }

    public function getId(): ?int { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function getRegistrationTime(): ?int { return $this->registrationTime; }
    public function getCanNotLoginBefore(): ?int { return $this->canNotLoginBefore; }
}
