<?php

namespace App\Entity\Territory;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Entity\BaseEntity;
use App\Repository\Territory\AlgerianWilayaRepository;
use App\Service\Api\ApiServices;
use App\State\Territory\AlgerianWilayaProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use SortDirection;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A wilaya of the division of 2019 (58 wilayas). The API returns the wilaya only, with
 * the number of its daïras and communes: the daïras and the communes will have their own APIs.
 *
 * The documentation of the API is templates/docs/services/wilayas.html.twig:
 * update it when the serialized fields change.
 */
#[ORM\Entity(repositoryClass: AlgerianWilayaRepository::class)]
#[UniqueEntity('code')]
#[ApiResource(
    // The version is in the URL: a v2 can run next to the v1 (/api/v2/...).
    routePrefix: '/v1',
    operations: [
        new GetCollection(
            uriTemplate: '/wilayas',
            description: 'The 58 wilayas of Algeria, sorted by code.',
            paginationEnabled: false,
            order: ['code' => 'ASC'],
            normalizationContext: ['groups' => [self::LIST]],
        ),
        new Get(
            uriTemplate: '/wilayas/{code}',
            requirements: ['code' => '\d+'],
            description: 'One wilaya, found by its code. The zeros on the left are ignored: 5, 05 and 005 give wilaya 05.',
            normalizationContext: ['groups' => [self::LIST]],
            provider: AlgerianWilayaProvider::class,
        ),
    ],
    formats: ['json' => ['application/json']],
    // The token of the call must belong to this service (see App\Security\ApiServiceVoter).
    security: "is_granted('API_SERVICE', '".ApiServices::WILAYAS."')",
    securityMessage: 'This API token does not give access to this API.',
)]
class AlgerianWilaya extends BaseEntity
{
    public const LIST = 'algerian_wilaya:list';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[ApiProperty(identifier: false)]
    private ?int $id = null;

    /** Number of the wilaya with 2 digits, for example "01" or "16". */
    #[ORM\Column(length: 2, unique: true)]
    #[ApiProperty(identifier: true)]
    #[Groups([self::LIST])]
    #[Assert\NotBlank]
    #[Assert\Regex('/^\d{2}$/')]
    private ?string $code = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nameFr = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nameEn = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nameAr = null;

    /** Area in km². Null until an administrator enters it from an official source. */
    #[ORM\Column(nullable: true)]
    #[Groups([self::LIST])]
    #[Assert\Positive]
    private ?float $area = null;

    #[ORM\Column(nullable: true)]
    #[Groups([self::LIST])]
    #[Assert\PositiveOrZero]
    private ?int $population = null;

    /** Year of the census or of the estimate of $population. */
    #[ORM\Column(nullable: true)]
    #[Groups([self::LIST])]
    #[Assert\Range(min: 1900, max: 2100)]
    private ?int $populationYear = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?AlgerianCommune $chefLieu = null;

    /** @var Collection<int, AlgerianDaira> */
    #[ORM\OneToMany(targetEntity: AlgerianDaira::class, mappedBy: 'wilaya', fetch: 'EXTRA_LAZY')]
    #[ORM\OrderBy(['nameFr' => SortDirection::Ascending])]
    private Collection $dairas;

    /** @var Collection<int, AlgerianCommune> */
    #[ORM\OneToMany(targetEntity: AlgerianCommune::class, mappedBy: 'wilaya', fetch: 'EXTRA_LAZY')]
    #[ORM\OrderBy(['nameFr' => SortDirection::Ascending])]
    private Collection $communes;

    public function __construct()
    {
        parent::__construct();
        $this->dairas = new ArrayCollection();
        $this->communes = new ArrayCollection();
    }

    public function __toString(): string
    {
        return \sprintf('%s - %s', $this->code, $this->nameFr);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getNameFr(): ?string
    {
        return $this->nameFr;
    }

    public function setNameFr(?string $nameFr): static
    {
        $this->nameFr = $nameFr;

        return $this;
    }

    public function getNameEn(): ?string
    {
        return $this->nameEn;
    }

    public function setNameEn(?string $nameEn): static
    {
        $this->nameEn = $nameEn;

        return $this;
    }

    public function getNameAr(): ?string
    {
        return $this->nameAr;
    }

    public function setNameAr(?string $nameAr): static
    {
        $this->nameAr = $nameAr;

        return $this;
    }

    /**
     * The "name" field of the API: one key per language of the site.
     *
     * @return array{fr: string|null, en: string|null, ar: string|null}
     */
    #[Groups([self::LIST])]
    #[SerializedName('name')]
    public function getNames(): array
    {
        return ['fr' => $this->nameFr, 'en' => $this->nameEn, 'ar' => $this->nameAr];
    }

    public function getArea(): ?float
    {
        return $this->area;
    }

    public function setArea(?float $area): static
    {
        $this->area = $area;

        return $this;
    }

    public function getPopulation(): ?int
    {
        return $this->population;
    }

    public function setPopulation(?int $population): static
    {
        $this->population = $population;

        return $this;
    }

    public function getPopulationYear(): ?int
    {
        return $this->populationYear;
    }

    public function setPopulationYear(?int $populationYear): static
    {
        $this->populationYear = $populationYear;

        return $this;
    }

    public function getChefLieu(): ?AlgerianCommune
    {
        return $this->chefLieu;
    }

    public function setChefLieu(?AlgerianCommune $chefLieu): static
    {
        $this->chefLieu = $chefLieu;

        return $this;
    }

    /**
     * The "chefLieu" field of the API: the names of the commune, or null.
     *
     * @return array{fr: string|null, en: string|null, ar: string|null}|null
     */
    #[Groups([self::LIST])]
    #[SerializedName('chefLieu')]
    public function getChefLieuNames(): ?array
    {
        return $this->chefLieu?->getNames();
    }

    #[Groups([self::LIST])]
    public function getDairaCount(): int
    {
        return $this->dairas->count();
    }

    /**
     * @return Collection<int, AlgerianDaira>
     */
    public function getDairas(): Collection
    {
        return $this->dairas;
    }

    public function addDaira(AlgerianDaira $daira): static
    {
        if (!$this->dairas->contains($daira)) {
            $this->dairas->add($daira);
            $daira->setWilaya($this);
        }

        return $this;
    }

    #[Groups([self::LIST])]
    public function getCommuneCount(): int
    {
        return $this->communes->count();
    }

    /**
     * @return Collection<int, AlgerianCommune>
     */
    public function getCommunes(): Collection
    {
        return $this->communes;
    }

    public function addCommune(AlgerianCommune $commune): static
    {
        if (!$this->communes->contains($commune)) {
            $this->communes->add($commune);
            $commune->setWilaya($this);
        }

        return $this;
    }
}
