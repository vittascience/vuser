<?php


namespace User\Entity;

use Doctrine\ORM\Mapping as ORM;
use Utils\Exceptions\EntityDataIntegrityException;
use User\Entity\User;

#[ORM\Table(name: 'user_regulars')]
#[ORM\Entity(repositoryClass: \User\Repository\RegularRepository::class)]
class Regular
{

    // REG_BIO checks if string contains only letters and digits and the length is between 1 and 1000
    const REG_BIO = "/^[a-zA-ZáàâäãåçéèêëíìîïñóòôöõúùûüýÿæœÁÀÂÄÃÅÇÉÈÊËÍÌÎÏÑÓÒÔÖÕÚÙÛÜÝŸÆŒ]{1}[\w\sáàâäãåçéèêëíìîïñóòôöõúùûüýÿæœÁÀÂÄÃÅÇÉÈÊËÍÌÎÏÑÓÒÔÖÕÚÙÛÜÝŸÆŒ'&@-_()]{0,1999}[\wáàâäãåçéèêëíìîïñóòôöõúùûüýÿæœÁÀÂÄÃÅÇÉÈÊËÍÌÎÏÑÓÒÔÖÕÚÙÛÜÝŸÆŒ)]{0,1}$/";

    /**
     * @var User
     */
    #[ORM\JoinColumn(name: 'id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\Id]
    #[ORM\OneToOne(targetEntity: \User\Entity\User::class)]
    private $user;

    #[ORM\Column(name: 'bio', type: 'string', length: 2000, nullable: true)]
    private $bio;


    /**
     * @var string
     */
    #[ORM\Column(name: 'email', type: 'string', length: 255, unique: true, nullable: false)]
    private $email;


    /**
     * @var string
     */
    #[ORM\Column(name: 'telephone', type: 'string', length: 255, nullable: true)]
    private $telephone = NULL;


    /**
     * @var string
     */
    #[ORM\Column(name: 'confirm_token', type: 'string', length: 250, nullable: true)]
    private $confirmToken = null;


    /**
     * @var bool
     */
    #[ORM\Column(name: 'contact_flag', type: 'boolean', options: ['default' => true])]
    private $contactFlag = false;


    /**
     * @var bool
     */
    #[ORM\Column(name: 'newsletter', type: 'boolean', options: ['default' => true])]
    private $newsletter = false;


    /**
     * @var bool
     */
    #[ORM\Column(name: 'mail_messages', type: 'boolean')]
    private $mailMessages = false;


    /**
     * @var bool
     */
    #[ORM\Column(name: 'is_active', type: 'boolean', options: ['default' => false])]
    private $active = false;


    /**
     * @var string
     */
    #[ORM\Column(name: 'recovery_token', type: 'string', length: 255, nullable: true)]
    private $recoveryToken = null;


    /**
     * @var string
     */
    #[ORM\Column(name: 'new_mail', type: 'string', length: 1000, nullable: true)]
    private $newMail = null;


    /**
     * @var bool
     */
    #[ORM\Column(name: 'is_admin', type: 'boolean', options: ['default' => false])]
    private $isAdmin = null;


    /**
     * @var bool
     */
    #[ORM\Column(name: 'private_flag', type: 'boolean')]
    private $privateFlag = false;

    /**
     * @var string
     */
    #[ORM\Column(name: 'from_sso', type: 'string', nullable: true)]
    private $fromSso = null;

    /**
     * @var string
     */
    #[ORM\Column(name: 'roles', type: 'string', length: 255, nullable: true)]
    private $roles = null;

    public function __construct(User $user, $email, $bio = NULL, $telephone = NULL, $privateFlag = false, $isAdmin = false, $newMail = null, $recoveryToken = null, $active = false, $mailMessages = false, $newsletter = false, $contactFlag = false, $confirmToken = null)
    {
        $this->setUser($user);
        $this->setEmail($email);
        $this->setBio($bio);
        $this->setTelephone($telephone);
        $this->setPrivateFlag($privateFlag);
        $this->setIsAdmin($isAdmin);
        $this->setNewMail($newMail);
        $this->setRecoveryToken($recoveryToken);
        $this->setActive($active);
        $this->setMailMessages($mailMessages);
        $this->setNewsletter($newsletter);
        $this->setContactFlag($contactFlag);
        $this->setConfirmToken($confirmToken);
    }

    /**
     * @return User
     */
    public function getUser(): ?User
    {
        return $this->user;
    }
    /**
     * @param User $id
     */
    public function setUser(User $user)
    {
        $this->user = $user;
    }
    /** 
     * @return bool
     */
    public function getIsAdmin(): bool
    {
        return $this->isAdmin;
    }

    /**
     * @param bool $isAdmin
     */
    public function setIsAdmin(bool $isAdmin)
    {
        $this->isAdmin = $isAdmin;
    }

    /**
     * @return string
     */
    public function getBio(): ?string
    {
        return $this->bio;
    }

    /**
     * @param string $bio
     */
    public function setBio(?string $bio)
    {
        $this->bio = $bio === null ? null : htmlspecialchars($bio);
    }


    /**
     * @return string
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * @param string $email
     */
    public function setEmail(string $email)
    {
        $this->email = $email;
    }


    /**
     * @return int
     */
    public function isActive(): ?int
    {
        return $this->active;
    }

    /**
     * @param bool $active
     */
    public function setActive(bool $active)
    {
        $this->active = $active;
    }

    /**
     * @return string
     */
    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    /**
     * @param string $telephone
     */
    public function setTelephone(?string $telephone)
    {
        $this->telephone = $telephone;
    }

    /**
     * @return string
     */
    public function getConfirmToken(): ?string
    {
        return $this->confirmToken;
    }

    /**
     * @param string $confirmToken
     */
    public function setConfirmToken(?string $confirmToken)
    {
        $this->confirmToken = $confirmToken;
    }

    /**
     * @return bool
     */
    public function isContactFlag(): bool
    {
        return $this->contactFlag;
    }

    /**
     * @param bool $contactFlag
     */
    public function setContactFlag(bool $contactFlag)
    {
        $this->contactFlag = $contactFlag;
    }

    /**
     * @return bool
     */
    public function isNewsletter(): bool
    {
        return $this->newsletter;
    }

    /**
     * @param bool $newsletter
     */
    public function setNewsletter(bool $newsletter)
    {
        $this->newsletter = $newsletter;
    }

    /**
     * @return bool
     */
    public function isMailMessages(): bool
    {
        return $this->mailMessages;
    }

    /**
     * @param bool $mailMessages
     */
    public function setMailMessages(bool $mailMessages)
    {
        $this->mailMessages = $mailMessages;
    }

    /**
     * @return string
     */
    public function getRecoveryToken(): ?string
    {
        return $this->recoveryToken;
    }

    /**
     * @param string $recoveryToken
     */
    public function setRecoveryToken(?string $recoveryToken)
    {
        $this->recoveryToken = $recoveryToken;
    }

    /** Jeton de réinitialisation du mot de passe en cours et égal à celui donné. */
    public function matchesRecoveryToken(string $token): bool
    {
        return $this->recoveryToken !== null && $token !== '' && hash_equals($this->recoveryToken, $token);
    }

    /** Crée un jeton de réinitialisation du mot de passe et le rend. */
    public function newRecoveryToken(): string
    {
        $this->recoveryToken = bin2hex(random_bytes(32));
        return $this->recoveryToken;
    }

    /**
     * @return string
     */
    public function getNewMail(): ?string
    {
        return $this->newMail;
    }

    /**
     * @param string $newMail
     */
    public function setNewMail(?string $newMail)
    {
        $this->newMail = $newMail;
    }
    /**
     * @return bool
     */
    public function isPrivateFlag(): bool
    {
        return $this->privateFlag;
    }

    /**
     * @param bool $privateFlag
     */
    public function setPrivateFlag(bool $privateFlag)
    {
        $this->privateFlag = $privateFlag;
    }

    /**
     * @return string
     */
    public function isFromSso(): ?string
    {
        return $this->fromSso;
    }

    /**
     * @param string $fromSso
     */
    public function setFromSso(?string $fromSso)
    {
        $this->fromSso = $fromSso;
    }

    /**
     * @return array
     */
    public function getRoles(): array
    {
        if (empty($this->roles)) {
            return [];
        }
        $decoded = json_decode($this->roles, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array $roles
     */
    public function setRoles(array $roles)
    {
        $this->roles = json_encode($roles);
    }

    /**
     * Add a role to the user's roles
     * @param string $roleName - The role name (e.g., "ROLE_USER")
     */
    public function addRole(string $roleName)
    {
        $currentRoles = $this->getRoles();
        if (!in_array($roleName, $currentRoles)) {
            $currentRoles[] = $roleName;
            $this->setRoles($currentRoles);
        }
    }

    /**
     * Remove a role from the user's roles
     * @param string $roleName - The role name (e.g., "ROLE_USER")
     */
    public function removeRole(string $roleName)
    {
        $currentRoles = $this->getRoles();
        $currentRoles = array_values(array_filter($currentRoles, function($name) use ($roleName) {
            return $name !== $roleName;
        }));
        $this->setRoles($currentRoles);
    }

    /**
     * Check if the user has a specific role
     * @param string $roleName - The role name (e.g., "ROLE_USER")
     * @return bool
     */
    public function hasRole(string $roleName): bool
    {
        return in_array($roleName, $this->getRoles(), true);
    }

    public function jsonSerialize(): mixed
    {
        $array = [
            "bio" => $this->getBio(),
            "email" => $this->getEmail(),
            "fromSSO" => $this->isFromSso(),
        ];
        return $array;
    }

    public static function jsonDeserialize($jsonDecoded)
    {
        $classInstance = new self(new User(), "abc@vittascience.com");
        foreach ($jsonDecoded as $attributeName => $attributeValue) {
            $classInstance->{$attributeName} = $attributeValue;
        }
        return $classInstance;
    }
}
