<?php

namespace App\Entity\Calendar;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use App\Entity\BaseEntity;
use App\Enum\Calendar\HolidayType;
use App\Repository\Calendar\AlgerianHolidayRepository;
use App\Service\Api\ApiServices;
use App\State\Calendar\AlgerianHolidayProvider;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * One public holiday in Algeria. A holiday of several days, such as Eid al-Adha,
 * has one row per day, with the same code.
 *
 * The documentation of the API is templates/docs/services/holidays.html.twig:
 * update it when the serialized fields change.
 */
#[ORM\Entity(repositoryClass: AlgerianHolidayRepository::class)]
#[ORM\UniqueConstraint(columns: ['code', 'date'])]
#[ORM\Index(columns: ['year'])]
#[UniqueEntity(['code', 'date'], message: 'algerian_holiday.already_exists')]
#[ApiResource(
    // The version is in the URL: a v2 can run next to the v1 (/api/v2/...).
    routePrefix: '/v1',
    operations: [
        new GetCollection(
            uriTemplate: '/algerian-holidays/{year}',
            uriVariables: [
                'year' => new Link(
                    fromClass: self::class,
                    identifiers: ['year'],
                    schema: ['type' => 'integer', 'minimum' => 1000, 'maximum' => 9999],
                    description: 'Year with 4 digits, for example 2027.',
                ),
            ],
            requirements: ['year' => '\d{4}'],
            description: 'The public holidays of one year in Algeria. Optional query parameter: type (national, religious or exceptional).',
            paginationEnabled: false,
            provider: AlgerianHolidayProvider::class,
        ),
        new GetCollection(
            uriTemplate: '/algerian-holidays',
            description: 'The public holidays of the current year in Algeria. Optional query parameter: type (national, religious or exceptional).',
            paginationEnabled: false,
            provider: AlgerianHolidayProvider::class,
        ),
    ],
    formats: ['json' => ['application/json']],
    // The token of the call must belong to this service (see App\Security\ApiServiceVoter).
    security: "is_granted('API_SERVICE', '".ApiServices::HOLIDAYS."')",
    securityMessage: 'This API token does not give access to this API.',
    normalizationContext: ['groups' => [self::READ]],
)]
class AlgerianHoliday extends BaseEntity
{
    public const READ = 'algerian_holiday:read';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Groups([self::READ])]
    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $date = null;

    /** Copy of the year of $date, so that the API filters on an indexed column. */
    #[ORM\Column]
    private ?int $year = null;

    /** Stable identifier of the holiday, the same every year, for example "independence_day". */
    #[ORM\Column(length: 60)]
    #[Groups([self::READ])]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9_]+$/')]
    #[Assert\Length(max: 60)]
    private ?string $code = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private ?string $nameFr = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private ?string $nameEn = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private ?string $nameAr = null;

    #[ORM\Column(enumType: HolidayType::class)]
    #[Groups([self::READ])]
    #[Assert\NotNull]
    private ?HolidayType $type = null;

    /** Position of the day in the holiday: 1, 2 or 3 for the three days of Eid al-Adha. */
    #[ORM\Column]
    #[Groups([self::READ])]
    #[SerializedName('day')]
    #[Assert\Positive]
    private int $dayNumber = 1;

    public function __toString(): string
    {
        return \sprintf('%s, %s', $this->nameFr, $this->date?->format('d/m/Y'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(?\DateTimeImmutable $date): static
    {
        $this->date = $date;
        $this->year = null !== $date ? (int) $date->format('Y') : null;

        return $this;
    }

    public function getYear(): ?int
    {
        return $this->year;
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
    #[Groups([self::READ])]
    #[SerializedName('name')]
    public function getNames(): array
    {
        return ['fr' => $this->nameFr, 'en' => $this->nameEn, 'ar' => $this->nameAr];
    }

    public function getLocalizedName(string $locale): ?string
    {
        return match ($locale) {
            'en' => $this->nameEn ?? $this->nameFr,
            'ar' => $this->nameAr ?? $this->nameFr,
            default => $this->nameFr,
        };
    }

    public function getType(): ?HolidayType
    {
        return $this->type;
    }

    public function setType(?HolidayType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getDayNumber(): int
    {
        return $this->dayNumber;
    }

    public function setDayNumber(int $dayNumber): static
    {
        $this->dayNumber = $dayNumber;

        return $this;
    }
}
