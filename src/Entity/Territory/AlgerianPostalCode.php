<?php

namespace App\Entity\Territory;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use App\Entity\BaseEntity;
use App\Repository\Territory\AlgerianPostalCodeRepository;
use App\Service\Api\ApiServices;
use App\State\Territory\AlgerianPostalCodeCollectionProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A postal code of Algeria, with the places that use it: post offices, districts and villages.
 * app:territory:import-postal-codes creates the postal codes.
 *
 * The first 2 digits are the number of a wilaya before 2019: the code of Aflou (wilaya 59) is
 * still 03001. Only the communes give the wilaya of today.
 *
 * The documentation of the API is templates/docs/services/postal-codes.html.twig: update it
 * when the serialized fields change.
 */
#[ORM\Entity(repositoryClass: AlgerianPostalCodeRepository::class)]
#[UniqueEntity('code')]
#[ApiResource(
    // The version is in the URL: a v2 can run next to the v1 (/api/v2/...).
    routePrefix: '/v1',
    operations: [
        new GetCollection(
            uriTemplate: '/postal-codes',
            description: 'The postal codes of Algeria, sorted by code. Optional query parameters: wilaya (code of a wilaya, for example 59) and commune (code of a commune, for example 5901). With a parameter, the postal codes without a known commune are not in the list.',
            paginationEnabled: false,
            provider: AlgerianPostalCodeCollectionProvider::class,
            openapi: new Operation(parameters: [
                new Parameter('wilaya', 'query', 'Code of a wilaya, for example 59.', schema: ['type' => 'string']),
                new Parameter('commune', 'query', 'Code of a commune, for example 5901.', schema: ['type' => 'string']),
            ]),
        ),
        new Get(
            uriTemplate: '/postal-codes/{code}',
            requirements: ['code' => '\d{5}'],
            description: 'One postal code with 5 digits, for example 03001.',
        ),
    ],
    formats: ['json' => ['application/json']],
    // The token of the call must belong to this service (see App\Security\ApiServiceVoter).
    security: "is_granted('API_SERVICE', '".ApiServices::POSTAL_CODES."')",
    securityMessage: 'This API token does not give access to this API.',
    normalizationContext: ['groups' => [self::READ]],
)]
class AlgerianPostalCode extends BaseEntity
{
    public const READ = 'algerian_postal_code:read';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[ApiProperty(identifier: false)]
    private ?int $id = null;

    #[ORM\Column(length: 5, unique: true)]
    #[ApiProperty(identifier: true)]
    #[Groups([self::READ])]
    #[Assert\NotBlank]
    #[Assert\Regex('/^\d{5}$/')]
    private ?string $code = null;

    /**
     * The communes of the postal code. Empty when the source does not tell them.
     *
     * @var Collection<int, AlgerianCommune>
     */
    #[ORM\ManyToMany(targetEntity: AlgerianCommune::class)]
    private Collection $communes;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    #[Groups([self::READ])]
    #[Assert\Count(min: 1)]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 180)])]
    private array $places = [];

    public function __construct()
    {
        parent::__construct();
        $this->communes = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->code;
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

        return $this;
    }

    public function removeCommune(AlgerianCommune $commune): static
    {
        $this->communes->removeElement($commune);

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getPlaces(): array
    {
        return $this->places;
    }

    /**
     * @param array<string> $places
     */
    public function setPlaces(array $places): static
    {
        // The form of the back office leaves holes in the keys when a place is removed.
        $this->places = array_values($places);

        return $this;
    }

    /**
     * The "communes" field of the API: their code, their names and their wilaya.
     *
     * @return list<array{code: string|null, name: array{fr: string|null, en: string|null, ar: string|null}, wilaya: array{code: string|null, name: array{fr: string|null, en: string|null, ar: string|null}}|null}>
     */
    #[Groups([self::READ])]
    #[SerializedName('communes')]
    public function getCommuneSummaries(): array
    {
        return array_map(
            static fn (AlgerianCommune $commune): array => ['code' => $commune->getCode(), 'name' => $commune->getNames(), 'wilaya' => $commune->getWilayaSummary()],
            array_values($this->communes->toArray()),
        );
    }
}
