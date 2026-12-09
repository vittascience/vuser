<?php

namespace User\Entity;

use Doctrine\ORM\Mapping as ORM;
use Utils\Exceptions\EntityDataIntegrityException;
use User\Entity\User;

#[ORM\Table(name: 'user_classroom_users')]
#[ORM\Index(name: 'idx_uc_gar_id', columns: ['gar_id'])]
#[ORM\Index(name: 'idx_uc_school_id', columns: ['school_id'])]
#[ORM\Entity(repositoryClass: \User\Repository\ClassroomUserRepository::class)]
class ClassroomUser implements \JsonSerializable, \Utils\JsonDeserializer
{
    /**
     * @var User
     */
    #[ORM\JoinColumn(name: 'user', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\Id]
    #[ORM\OneToOne(targetEntity: \User\Entity\User::class)]
    private $id = null;

    /**
     * @var string
     */
    #[ORM\Column(name: 'gar_id', type: 'string', length: 255, nullable: true)]
    private $garId;

    /**
     * @var string
     */
    #[ORM\Column(name: 'canope_id', type: 'string', length: 255, nullable: true)]
    private $canopeId;
    
    /**
     * @var string
     */
    #[ORM\Column(name: 'school_id', type: 'string', length: 8, nullable: true)]
    private $schoolId;
    /**
     * @var string
     */
    #[ORM\Column(name: 'is_teacher', type: 'boolean', nullable: true)]
    private $isTeacher = false;
    /**
     * @var string
     */
    #[ORM\Column(name: 'mail_teacher', type: 'string', length: 255, nullable: true)]
    private $mailTeacher;

    /**
     * @var string
     */
    #[ORM\Column(name: 'saml_id', type: 'string', length: 255, nullable: true)]
    private $samlId;

    /**
     * GAR restriction code (E_MS4 for students, P_MS4 for teachers/staff), used to gate IAG access.
     * @var string
     */
    #[ORM\Column(name: 'gar_ms4', type: 'string', length: 255, nullable: true)]
    private $garMs4;

    public function __construct(User $user, $garId = NULL, $schoolId = NULL, $isTeacher = false, $mailTeacher = NULL, $samlId = NULL)
    {
        $this->setId($user);
        $this->setSchoolId($schoolId);
        $this->setGarId($garId);
        $this->setIsTeacher($isTeacher);
        $this->setMailTeacher($mailTeacher);
        $this->setSamlId($samlId);
    }

    /**
     * @return string
     */
    public function getGarId()
    {
        return $this->garId;
    }
    /**
     * @param string $garId
     */
    public function setGarId($garId)
    {
        if (is_string($garId) || $garId == NULL) {
            if ($garId === null || strlen($garId) < 255) {
                $this->garId = $garId;
            } else {
                throw new EntityDataIntegrityException("garId needs to have a lenght null or less than 255 characters");
            }
        } else {
            throw new EntityDataIntegrityException("garId needs to be string or null ");
        }
    }

    /**
     * Get the value of canopeId
     *
     * @return  string
     */ 
    public function getCanopeId()
    {
        return $this->canopeId;
    }

    /**
     * Set the value of canopeId
     *
     * @param  string  $canopeId
     *
     * @return  self
     */ 
    public function setCanopeId($canopeId)
    {
        // the $canopeId is not a string and not an int (meaning an object or array) OR is empty
        if((!is_string($canopeId) && !is_numeric($canopeId)) || !$canopeId){
            throw new EntityDataIntegrityException("Invalid Value provided for the canope user id");
        }
        $this->canopeId = $canopeId;

        return $this;
    }

    /**
     * @return User
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @param User $id
     */
    public function setId($id)
    {

        $this->id = $id;
    }

    /**
     * @return string
     */
    public function getSchoolId()
    {
        return $this->schoolId;
    }
    /**
     * @param string $schoolId
     */
    public function setSchoolId($schoolId)
    {
        if (is_string($schoolId) || $schoolId == NULL) {
            if ($schoolId === null || $schoolId === '' || strlen($schoolId) == 8) {
                $this->schoolId = $schoolId;
            } else {
                throw new EntityDataIntegrityException("schoolId needs to have a lenght null or equal to 8");
            }
        } else {
            throw new EntityDataIntegrityException("schoolId needs to be string or null");
        }
    }
    /**
     * @return string
     */
    public function getMailTeacher()
    {
        return $this->mailTeacher;
    }
    /**
     * @param string $mailTeacher
     */
    public function setMailTeacher($mailTeacher)
    {
        if ($mailTeacher == NULL || filter_var($mailTeacher, FILTER_VALIDATE_EMAIL) || $mailTeacher = "") {
            $this->mailTeacher = $mailTeacher;
        } else {
            throw new EntityDataIntegrityException("invalid e-mail adresse : " . $mailTeacher);
        }
    }

    /**
     * @return boolean
     */
    public function getIsTeacher()
    {
        return $this->isTeacher;
    }
    /**
     * @param boolean $isTeacher
     */
    public function setIsTeacher($isTeacher)
    {
        if (is_bool($isTeacher)) {
            $this->isTeacher = $isTeacher;
        } else {
            throw new EntityDataIntegrityException("isTeacher needs to be boolean");
        }
    }

    /**
     * Get the value of samlId
     *
     * @return  string
     */
    public function getSamlId()
    {
        return $this->samlId;
    }

    /**
     * Set the value of samlId
     *
     * @param  string  $samlId
     *
     * @return  self
     */
    public function setSamlId(?string $samlId)
    {
        $this->samlId = $samlId;
        return $this;
    }

    /**
     * @return string
     */
    public function getGarMs4()
    {
        return $this->garMs4;
    }

    /**
     * @param string $garMs4
     */
    public function setGarMs4($garMs4)
    {
        if (is_string($garMs4) || $garMs4 == NULL) {
            if ((strlen($garMs4) == 0 || strlen($garMs4) < 255)) {
                $this->garMs4 = $garMs4;
            } else {
                throw new EntityDataIntegrityException("garMs4 needs to have a lenght null or less than 255 characters");
            }
        } else {
            throw new EntityDataIntegrityException("garMs4 needs to be string or null");
        }
    }

    public function jsonSerialize(): mixed
    {
        $id = $this->getId();
        if ($id != null) {
            $id = $this->getId()->jsonSerialize();
        }
        return [
            'garId' => $this->getGarId(),
            'schoolId' => $this->getSchoolId(),
            'mailTeacher' => $this->getMailTeacher(),
            'isTeacher' => $this->getIsTeacher(),
            'id' => $id,
            'samlId' => $this->getSamlId(),
            'garMs4' => $this->getGarMs4()
        ];
    }

    public static function jsonDeserialize($jsonDecoded)
    {
        $classInstance = new self(new User());
        foreach ($jsonDecoded as $attributeName => $attributeValue) {
            $classInstance->{$attributeName} = $attributeValue;
        }
        return $classInstance;
    }
}
