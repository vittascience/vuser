<?php

namespace User\Entity;

use Doctrine\ORM\Mapping as ORM;
use User\Entity\User;

#[ORM\Table(name: 'connection_tokens')]
#[ORM\Index(name: 'IDX_99FD688EFF795F28', columns: ['user_ref'])]
#[ORM\Entity(repositoryClass: \User\Repository\ConnectionTokenRepository::class)]
class ConnectionToken 
{
    /**
     * @var int
     */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    private $id;

    /**
     * @var User
     */
    #[ORM\JoinColumn(name: 'user_ref', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: \User\Entity\User::class)]
    private $userRef;

    /**
     * @var string
     */
    #[ORM\Column(name: 'token', type: 'string', length: 250)]
    private $token;

    /**
     * @var \DateTime
     */
    #[ORM\Column(name: 'last_time_active', type: 'datetime', nullable: true, options: ['default' => new \Doctrine\DBAL\Schema\DefaultExpression\CurrentTimestamp()], columnDefinition: 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP')]
    private $lastTimeActive;

    /**
     * @var \DateTime
     */
    #[ORM\Column(name: 'date_inserted', type: 'datetime', nullable: true, options: ['default' => new \Doctrine\DBAL\Schema\DefaultExpression\CurrentTimestamp()], columnDefinition: 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP')]
    private $dateInserted;

    /**
     * @var bool
     */
    #[ORM\Column(name: 'is_expired', type: 'boolean', options: ['default' => false])]
    private $isExpired;


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserRef(): ?User
    {
        return $this->userRef;
    }

    public function setUserRef(?User $userRef): void
    {
        $this->userRef = $userRef;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function setToken(?string $token): void
    {
        $this->token = $token;
    }

    public function getLastTimeActive(): ?\DateTime
    {
        return $this->lastTimeActive;
    }

    public function setLastTimeActive(?\DateTime $lastTimeActive): void
    {
        $this->lastTimeActive = $lastTimeActive;
    }

    public function getDateInserted(): ?\DateTime
    {
        return $this->dateInserted;
    }

    public function setDateInserted(?\DateTime $dateInserted): void
    {
        $this->dateInserted = $dateInserted;
    }

    public function getIsExpired(): ?bool
    {
        return $this->isExpired;
    }

    public function setIsExpired(?bool $isExpired): void
    {
        $this->isExpired = $isExpired;
    }
}