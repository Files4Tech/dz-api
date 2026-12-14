<?php

namespace App\Entity\Calendar;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use App\Entity\BaseEntity;
use App\Enum\Calendar\SchoolHolidayType;
use App\Repository\Calendar\AlgerianSchoolHolidayRepository;
use App\Service\Api\ApiServices;
use App\State\Calendar\AlgerianSchoolHolidayProvider;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * One period of school holidays in Algeria, the same in all the wilayas. The Ministry of National
 * Education announces "from Thursday 17 December in the evening to Sunday 3 January in the
 * morning": these two dates are saved, and the API also gives the first and last days off.
 *
 * The documentation of the API is templates/docs/services/school-holidays.html.twig:
 * update it when the serialized fields change.
 */
#[ORM\Entity(repositoryClass: AlgerianSchoolHolidayRepository::class)]
#[ORM\UniqueConstraint(columns: ['school_year', 'type'])]
#[UniqueEntity(['schoolYear', 'type'], message: 'algerian_school_holiday.already_exists')]
#[ApiResource(
    // The version is in the URL: a v2 can run next to the v1 (/api/v2/...).
    routePrefix: '/v1',
    operations: [
        new GetCollection(
            uriTemplate: '/school-holidays',
            description: 'The school holidays of the current school year in Algeria.',
            paginationEnabled: false,
            provider: AlgerianSchoolHolidayProvider::class,
        ),
        new GetCollection(
            uriTemplate: '/school-holidays/{schoolYear}',
            uriVariables: [
                'schoolYear' => new Link(
                    fromClass: self::class,
                    identifiers: ['schoolYear'],
                    schema: ['type' => 'string', 'pattern' => '^\d{4}-\d{4}$'],
                    description: 'School year, for example 2026-2027.',
                ),
            ],
            requirements: ['schoolYear' => '\d{4}-\d{4}'],
            description: 'The school holidays of one school year in Algeria.',
            paginationEnabled: false,
            provider: AlgerianSchoolHolidayProvider::class,
        ),
    ],
    formats: ['json' => ['application/json']],
    // The token of the call must belong to this service (see App\Security\ApiServiceVoter).
    security: "is_granted('API_SERVICE', '".ApiServices::SCHOOL_HOLIDAYS."')",
    securityMessage: 'This API token does not give access to this API.',
    normalizationContext: ['groups' => [self::READ]],
)]
class AlgerianSchoolHoliday extends BaseEntity
{
    public const READ = 'algerian_school_holiday:read';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** For example "2026-2027". */
    #[ORM\Column(length: 9)]
    #[Groups([self::READ])]
    #[Assert\NotBlank]
    #[Assert\Regex('/^\d{4}-\d{4}$/', message: 'algerian_school_holiday.school_year_format')]
    private ?string $schoolYear = null;

    #[ORM\Column(length: 20)]
    #[Groups([self::READ])]
    #[SerializedName('code')]
    #[Assert\NotNull]
    private ?SchoolHolidayType $type = null;

    /** The holidays start in the evening of this day. */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Groups([self::READ])]
    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $lastSchoolDay = null;

    /** The pupils go back to school in the morning of this day. */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Groups([self::READ])]
    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[Assert\NotNull]
    #[Assert\GreaterThan(propertyPath: 'lastSchoolDay', message: 'algerian_school_holiday.back_to_school_after')]
    private ?\DateTimeImmutable $backToSchoolDay = null;

    public function __toString(): string
    {
        return \sprintf('%s %s', $this->type?->names()['fr'], $this->schoolYear);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSchoolYear(): ?string
    {
        return $this->schoolYear;
    }

    public function setSchoolYear(?string $schoolYear): static
    {
        $this->schoolYear = $schoolYear;

        return $this;
    }

    public function getType(): ?SchoolHolidayType
    {
        return $this->type;
    }

    public function setType(?SchoolHolidayType $type): static
    {
        $this->type = $type;

        return $this;
    }

    /**
     * The "name" field of the API: one key per language of the site.
     *
     * @return array{fr: string, en: string, ar: string}|null
     */
    #[Groups([self::READ])]
    #[SerializedName('name')]
    public function getNames(): ?array
    {
        return $this->type?->names();
    }

    public function getLastSchoolDay(): ?\DateTimeImmutable
    {
        return $this->lastSchoolDay;
    }

    public function setLastSchoolDay(?\DateTimeImmutable $lastSchoolDay): static
    {
        $this->lastSchoolDay = $lastSchoolDay;

        return $this;
    }

    /** The first day off. */
    #[Groups([self::READ])]
    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    public function getStartDate(): ?\DateTimeImmutable
    {
        return $this->lastSchoolDay?->modify('+1 day');
    }

    /** The last day off. */
    #[Groups([self::READ])]
    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->backToSchoolDay?->modify('-1 day');
    }

    public function getBackToSchoolDay(): ?\DateTimeImmutable
    {
        return $this->backToSchoolDay;
    }

    public function setBackToSchoolDay(?\DateTimeImmutable $backToSchoolDay): static
    {
        $this->backToSchoolDay = $backToSchoolDay;

        return $this;
    }
}
