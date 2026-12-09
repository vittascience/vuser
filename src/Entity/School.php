<?php

namespace User\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use User\Repository\SchoolRepository;

/** Établissement de l'ancien référentiel (`data_schools`), proposé à l'inscription et dans le profil. */
#[ORM\Table(name: 'data_schools')]
#[ORM\Entity(repositoryClass: SchoolRepository::class, readOnly: true)]
class School
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'school_id', type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(name: 'school_name', type: Types::STRING, length: 255, nullable: true)]
    private ?string $name = null;

    #[ORM\Column(name: 'school_type', type: Types::STRING, length: 255, nullable: true)]
    private ?string $type = null;

    #[ORM\Column(name: 'school_status', type: Types::STRING, length: 255, nullable: true)]
    private ?string $status = null;

    #[ORM\Column(name: 'school_zip_code', type: Types::STRING, length: 255, nullable: true)]
    private ?string $zipCode = null;

    #[ORM\Column(name: 'school_town_code', type: Types::STRING, length: 255, nullable: true)]
    private ?string $townCode = null;

    #[ORM\Column(name: 'school_town_name', type: Types::STRING, length: 255, nullable: true)]
    private ?string $townName = null;

    #[ORM\Column(name: 'school_state_code', type: Types::STRING, length: 255, nullable: true)]
    private ?string $stateCode = null;

    #[ORM\Column(name: 'school_academy_code', type: Types::STRING, length: 255, nullable: true)]
    private ?string $academyCode = null;

    #[ORM\Column(name: 'school_region_code', type: Types::STRING, length: 255, nullable: true)]
    private ?string $regionCode = null;

    #[ORM\Column(name: 'school_is_maternelle', type: Types::STRING, length: 255, nullable: true)]
    private ?string $isMaternelle = null;

    #[ORM\Column(name: 'school_is_elementaire', type: Types::STRING, length: 255, nullable: true)]
    private ?string $isElementaire = null;

    #[ORM\Column(name: 'school_is_generale', type: Types::STRING, length: 255, nullable: true)]
    private ?string $isGenerale = null;

    #[ORM\Column(name: 'school_is_technologique', type: Types::STRING, length: 255, nullable: true)]
    private ?string $isTechnologique = null;

    #[ORM\Column(name: 'school_telephone', type: Types::STRING, length: 255, nullable: true)]
    private ?string $telephone = null;

    #[ORM\Column(name: 'school_fax', type: Types::STRING, length: 255, nullable: true)]
    private ?string $fax = null;

    #[ORM\Column(name: 'school_website', type: Types::STRING, length: 255, nullable: true)]
    private ?string $website = null;

    #[ORM\Column(name: 'school_mail', type: Types::STRING, length: 255, nullable: true)]
    private ?string $mail = null;

    #[ORM\Column(name: 'school_restauration', type: Types::STRING, length: 255, nullable: true)]
    private ?string $restauration = null;

    #[ORM\Column(name: 'school_ULIS', type: Types::STRING, length: 255, nullable: true)]
    private ?string $ulis = null;

    #[ORM\Column(name: 'school_apprenticeship', type: Types::STRING, length: 255, nullable: true)]
    private ?string $apprenticeship = null;

    #[ORM\Column(name: 'school_is_segpa', type: Types::STRING, length: 255, nullable: true)]
    private ?string $isSegpa = null;

    #[ORM\Column(name: 'school_art_section', type: Types::STRING, length: 255, nullable: true)]
    private ?string $artSection = null;

    #[ORM\Column(name: 'school_theater_section', type: Types::STRING, length: 255, nullable: true)]
    private ?string $theaterSection = null;

    #[ORM\Column(name: 'school_sport_section', type: Types::STRING, length: 255, nullable: true)]
    private ?string $sportSection = null;

    #[ORM\Column(name: 'school_international_section', type: Types::STRING, length: 255, nullable: true)]
    private ?string $internationalSection = null;

    #[ORM\Column(name: 'school_euro_section', type: Types::STRING, length: 255, nullable: true)]
    private ?string $euroSection = null;

    #[ORM\Column(name: 'school_agricultural_section', type: Types::STRING, length: 255, nullable: true)]
    private ?string $agriculturalSection = null;

    #[ORM\Column(name: 'school_military_section', type: Types::STRING, length: 255, nullable: true)]
    private ?string $militarySection = null;

    #[ORM\Column(name: 'school_jobs_section', type: Types::STRING, length: 255, nullable: true)]
    private ?string $jobsSection = null;

    #[ORM\Column(name: 'school_after_bac', type: Types::STRING, length: 255, nullable: true)]
    private ?string $afterBac = null;

    #[ORM\Column(name: 'school_belongs_to', type: Types::STRING, length: 255, nullable: true)]
    private ?string $belongsTo = null;

    #[ORM\Column(name: 'school_GRETA', type: Types::STRING, length: 255, nullable: true)]
    private ?string $greta = null;

    #[ORM\Column(name: 'school_siret_number', type: Types::STRING, length: 255, nullable: true)]
    private ?string $siretNumber = null;

    #[ORM\Column(name: 'school_onisep', type: Types::STRING, length: 255, nullable: true)]
    private ?string $onisep = null;

    #[ORM\Column(name: 'school_longitude', type: Types::FLOAT, nullable: true)]
    private ?float $longitude = null;

    #[ORM\Column(name: 'school_latitude', type: Types::FLOAT, nullable: true)]
    private ?float $latitude = null;

    #[ORM\Column(name: 'school_address_1', type: Types::STRING, length: 255, nullable: true)]
    private ?string $address1 = null;

    #[ORM\Column(name: 'school_address_2', type: Types::STRING, length: 255, nullable: true)]
    private ?string $address2 = null;

    #[ORM\Column(name: 'school_address_3', type: Types::STRING, length: 255, nullable: true)]
    private ?string $address3 = null;

    #[ORM\Column(name: 'school_is_professionnelle', type: Types::STRING, length: 255, nullable: true)]
    private ?string $isProfessionnelle = null;

    #[ORM\Column(name: 'school_accommodation', type: Types::STRING, length: 255, nullable: true)]
    private ?string $accommodation = null;

    #[ORM\Column(name: 'school_cinema_section', type: Types::STRING, length: 1000, nullable: true)]
    private ?string $cinemaSection = null;

    #[ORM\Column(name: 'school_students_amount', type: Types::STRING, length: 255, nullable: true)]
    private ?string $studentsAmount = null;

    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function getType(): ?string { return $this->type; }
    public function getAddress3(): ?string { return $this->address3; }

    /** Libellé proposé dans l'autocomplétion : « nom - commune ». */
    public function label(): string
    {
        return $this->name . " - " . $this->address3;
    }
}
