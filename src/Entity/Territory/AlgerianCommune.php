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
use App\Repository\Territory\AlgerianCommuneRepository;
use App\Service\Api\ApiServices;
use App\Service\Territory\TerritoryUnit;
use App\State\Territory\AlgerianCommuneCollectionProvider;
use App\State\Territory\AlgerianDairaCommunesProvider;
use App\State\Territory\LocatedCommuneProvider;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A commune of Algeria (1,541 communes), in a daïra.
 *
 * The code and the slug are given by DZ API (App\Service\Territory\TerritoryIdentifiers), not by
 * an official source. The documentation of the API is templates/docs/services/communes.html.twig:
 * update it when the serialized fields change.
 *
 * The wilaya of a commune is always the wilaya of its daïra: setDaira() sets it. The
 * wilaya is kept in the commune too, for the list of the communes of a wilaya.
 */
#[ORM\Entity(repositoryClass: AlgerianCommuneRepository::class)]
#[ORM\UniqueConstraint(columns: ['wilaya_id', 'name_fr'])]
#[UniqueEntity(['wilaya', 'nameFr'])]
#[UniqueEntity('code')]
#[UniqueEntity('slug')]
#[ApiResource(
    // The version is in the URL: a v2 can run next to the v1 (/api/v2/...).
    routePrefix: '/v1',
    operations: [
        new GetCollection(
            uriTemplate: '/communes',
            description: 'The communes of Algeria, sorted by code. Optional query parameters: wilaya (code of a wilaya, for example 16) and daira (code of a daïra, for example 1601).',
            paginationEnabled: false,
            provider: AlgerianCommuneCollectionProvider::class,
            openapi: new Operation(parameters: [
                new Parameter('wilaya', 'query', 'Code of a wilaya, for example 16.', schema: ['type' => 'string']),
                new Parameter('daira', 'query', 'Code of a daïra, for example 1601.', schema: ['type' => 'string']),
            ]),
            security: "is_granted('API_SERVICE', '".ApiServices::COMMUNES."')",
            securityMessage: 'This API token does not give access to this API.',
        ),
        new Get(
            uriTemplate: '/communes/{code}',
            requirements: ['code' => '\d{4}'],
            description: 'One commune, found by its code: the code of its wilaya, then 2 digits, for example 1601.',
            security: "is_granted('API_SERVICE', '".ApiServices::COMMUNES."')",
            securityMessage: 'This API token does not give access to this API.',
        ),
        new Get(
            uriTemplate: '/communes/slug/{slug}',
            uriVariables: ['slug' => new Link(fromClass: self::class, identifiers: ['slug'])],
            requirements: ['slug' => '[a-z0-9-]+'],
            description: 'One commune, found by its slug, for example bab-el-oued.',
            security: "is_granted('API_SERVICE', '".ApiServices::COMMUNES."')",
            securityMessage: 'This API token does not give access to this API.',
        ),
        // The communes of a daïra belong to the service of the daïras.
        new GetCollection(
            uriTemplate: '/dairas/{code}/communes',
            uriVariables: ['code' => new Link(fromClass: AlgerianDaira::class, toProperty: 'daira', identifiers: ['code'])],
            requirements: ['code' => '\d{4}'],
            description: 'The communes of one daïra, sorted by French name.',
            paginationEnabled: false,
            provider: AlgerianDairaCommunesProvider::class,
            security: "is_granted('API_SERVICE', '".ApiServices::DAIRAS."')",
            securityMessage: 'This API token does not give access to this API.',
        ),
        new Get(
            uriTemplate: '/locate',
            uriVariables: [],
            description: 'The commune that contains a GPS position (WGS 84). Required query parameters: lat (latitude) and lon (longitude), in decimal degrees.',
            provider: LocatedCommuneProvider::class,
            openapi: new Operation(parameters: [
                new Parameter('lat', 'query', 'Latitude in decimal degrees, for example 36.7538.', true, schema: ['type' => 'number']),
                new Parameter('lon', 'query', 'Longitude in decimal degrees, for example 3.0588.', true, schema: ['type' => 'number']),
            ]),
            security: "is_granted('API_SERVICE', '".ApiServices::LOCATE."')",
            securityMessage: 'This API token does not give access to this API.',
        ),
    ],
    formats: ['json' => ['application/json']],
    normalizationContext: ['groups' => [self::READ]],
)]
class AlgerianCommune extends BaseEntity implements TerritoryUnit
{
    public const READ = 'algerian_commune:read';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[ApiProperty(identifier: false)]
    private ?int $id = null;

    /**
     * The code of the wilaya, then the number of the commune in the wilaya, for example "1601".
     * Nullable in the database only, for the communes created before the codes:
     * app:territory:import-communes gives them a code.
     */
    #[ORM\Column(length: 4, unique: true, nullable: true)]
    #[ApiProperty(identifier: true)]
    #[Groups([self::READ])]
    #[Assert\Regex('/^\d{4}$/')]
    private ?string $code = null;

    /** For example "bab-el-oued", or "sidi-ali-27" when another commune has the same name. */
    #[ORM\Column(length: 120, unique: true, nullable: true)]
    #[Groups([self::READ])]
    #[Assert\Regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')]
    #[Assert\Length(max: 120)]
    private ?string $slug = null;

    #[ORM\ManyToOne(inversedBy: 'communes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?AlgerianWilaya $wilaya = null;

    // Nullable in the database only, for the communes created before the daïras:
    // app:territory:import-communes links them to their daïra.
    #[ORM\ManyToOne(inversedBy: 'communes')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Assert\NotNull]
    private ?AlgerianDaira $daira = null;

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

        return $this;
    }

    public function getDaira(): ?AlgerianDaira
    {
        return $this->daira;
    }

    public function setDaira(?AlgerianDaira $daira): static
    {
        $this->daira = $daira;
        if (null !== $daira) {
            $this->wilaya = $daira->getWilaya();
            $daira->addCommune($this);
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

    /**
     * The "daira" field of the API: its code and its names.
     *
     * @return array{code: string|null, name: array{fr: string|null, en: string|null, ar: string|null}}|null
     */
    #[Groups([self::READ])]
    #[SerializedName('daira')]
    public function getDairaSummary(): ?array
    {
        return null === $this->daira ? null : ['code' => $this->daira->getCode(), 'name' => $this->daira->getNames()];
    }
}
