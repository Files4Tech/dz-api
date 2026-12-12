<?php

namespace App\Entity\Territory;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use App\Entity\BaseEntity;
use App\Repository\Territory\AlgerianDairaRepository;
use App\Service\Api\ApiServices;
use App\Service\Territory\TerritoryUnit;
use App\State\Territory\AlgerianDairaCollectionProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use SortDirection;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A daïra of Algeria: a wilaya has one or more daïras, and a daïra has one or more
 * communes.
 *
 * The code and the slug are given by DZ API (App\Service\Territory\TerritoryIdentifiers), not by
 * an official source. The documentation of the API is templates/docs/services/dairas.html.twig:
 * update it when the serialized fields change.
 */
#[ORM\Entity(repositoryClass: AlgerianDairaRepository::class)]
#[ORM\UniqueConstraint(columns: ['wilaya_id', 'name_fr'])]
#[UniqueEntity(['wilaya', 'nameFr'])]
#[UniqueEntity('code')]
#[UniqueEntity('slug')]
#[ApiResource(
    // The version is in the URL: a v2 can run next to the v1 (/api/v2/...).
    routePrefix: '/v1',
    operations: [
        new GetCollection(
            uriTemplate: '/dairas',
            description: 'The daïras of Algeria, sorted by code. Optional query parameter: wilaya (code of a wilaya, for example 25).',
            paginationEnabled: false,
            provider: AlgerianDairaCollectionProvider::class,
            openapi: new Operation(parameters: [
                new Parameter('wilaya', 'query', 'Code of a wilaya, for example 16.', schema: ['type' => 'string']),
            ]),
        ),
        new Get(
            uriTemplate: '/dairas/{code}',
            requirements: ['code' => '\d{4}'],
            description: 'One daïra, found by its code: the code of its wilaya, then 2 digits, for example 2502.',
        ),
        new Get(
            uriTemplate: '/dairas/slug/{slug}',
            uriVariables: ['slug' => new Link(fromClass: self::class, identifiers: ['slug'])],
            requirements: ['slug' => '[a-z0-9-]+'],
            description: 'One daïra, found by its slug, for example constantine.',
        ),
    ],
    formats: ['json' => ['application/json']],
    // The token of the call must belong to this service (see App\Security\ApiServiceVoter).
    security: "is_granted('API_SERVICE', '".ApiServices::DAIRAS."')",
    securityMessage: 'This API token does not give access to this API.',
    normalizationContext: ['groups' => [self::READ]],
)]
class AlgerianDaira extends BaseEntity implements TerritoryUnit
{
    public const READ = 'algerian_daira:read';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[ApiProperty(identifier: false)]
    private ?int $id = null;

    /**
     * The code of the wilaya, then the number of the daïra in the wilaya, for example "2502".
     * Nullable in the database only, for the daïras created before the codes:
     * app:territory:import-communes gives them a code.
     */
    #[ORM\Column(length: 4, unique: true, nullable: true)]
    #[ApiProperty(identifier: true)]
    #[Groups([self::READ])]
    #[Assert\Regex('/^\d{4}$/')]
    private ?string $code = null;

    /** For example "constantine", or "el-kseur-06" when another daïra has the same name. */
    #[ORM\Column(length: 120, unique: true, nullable: true)]
    #[Groups([self::READ])]
    #[Assert\Regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')]
    #[Assert\Length(max: 120)]
    private ?string $slug = null;

    #[ORM\ManyToOne(inversedBy: 'dairas')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?AlgerianWilaya $wilaya = null;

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

    /** @var Collection<int, AlgerianCommune> */
    #[ORM\OneToMany(targetEntity: AlgerianCommune::class, mappedBy: 'daira', fetch: 'EXTRA_LAZY')]
    #[ORM\OrderBy(['nameFr' => SortDirection::Ascending])]
    private Collection $communes;

    public function __construct()
    {
        parent::__construct();
        $this->communes = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->nameFr;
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

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getWilaya(): ?AlgerianWilaya
    {
        return $this->wilaya;
    }

    public function setWilaya(?AlgerianWilaya $wilaya): static
    {
        $this->wilaya = $wilaya;
        // The communes of a daïra are always in the wilaya of the daïra.
        foreach ($this->communes as $commune) {
            $commune->setWilaya($wilaya);
        }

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
    #[Groups([self::READ])]
    #[SerializedName('name')]
    public function getNames(): array
    {
        return ['fr' => $this->nameFr, 'en' => $this->nameEn, 'ar' => $this->nameAr];
    }

    /**
     * The "wilaya" field of the API: its code and its names.
     *
     * @return array{code: string|null, name: array{fr: string|null, en: string|null, ar: string|null}}|null
     */
    #[Groups([self::READ])]
    #[SerializedName('wilaya')]
    public function getWilayaSummary(): ?array
    {
        return null === $this->wilaya ? null : ['code' => $this->wilaya->getCode(), 'name' => $this->wilaya->getNames()];
    }

    #[Groups([self::READ])]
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
        }
        if ($commune->getDaira() !== $this) {
            $commune->setDaira($this);
        }

        return $this;
    }
}
