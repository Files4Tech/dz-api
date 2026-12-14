<?php

namespace App\Entity\Finance;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use App\Entity\BaseEntity;
use App\Repository\Finance\AlgerianExchangeRateRepository;
use App\Service\Api\ApiServices;
use App\State\Finance\AlgerianExchangeRateProvider;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;

/**
 * The official price of a currency in Algerian dinars, on one day, as the Bank of Algeria
 * publishes it. app:finance:fetch-exchange-rates saves the rates every day.
 *
 * The documentation of the API is templates/docs/services/exchange-rates.html.twig: update it
 * when the serialized fields change.
 */
#[ORM\Entity(repositoryClass: AlgerianExchangeRateRepository::class)]
#[ORM\UniqueConstraint(columns: ['date', 'currency'])]
#[ApiResource(
    // The version is in the URL: a v2 can run next to the v1 (/api/v2/...).
    routePrefix: '/v1',
    operations: [
        new GetCollection(
            uriTemplate: '/exchange-rates',
            description: 'The latest official exchange rates of the Algerian dinar. With the optional query parameter currency (for example EUR), all the rates of this currency, the latest first.',
            paginationEnabled: false,
            provider: AlgerianExchangeRateProvider::class,
            openapi: new Operation(parameters: [
                new Parameter('currency', 'query', 'ISO 4217 code of a currency, for example EUR.', schema: ['type' => 'string']),
            ]),
        ),
        new GetCollection(
            uriTemplate: '/exchange-rates/{date}',
            uriVariables: [
                'date' => new Link(
                    fromClass: self::class,
                    identifiers: ['date'],
                    schema: ['type' => 'string', 'format' => 'date'],
                    description: 'Day of the rates, for example 2026-12-10.',
                ),
            ],
            requirements: ['date' => '\d{4}-\d{2}-\d{2}'],
            description: 'The official exchange rates of the Algerian dinar on one day.',
            paginationEnabled: false,
            provider: AlgerianExchangeRateProvider::class,
        ),
    ],
    formats: ['json' => ['application/json']],
    // The token of the call must belong to this service (see App\Security\ApiServiceVoter).
    security: "is_granted('API_SERVICE', '".ApiServices::EXCHANGE_RATES."')",
    securityMessage: 'This API token does not give access to this API.',
    normalizationContext: ['groups' => [self::READ]],
)]
class AlgerianExchangeRate extends BaseEntity
{
    public const READ = 'algerian_exchange_rate:read';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Groups([self::READ])]
    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    private \DateTimeImmutable $date;

    /** ISO 4217 code, for example "EUR". */
    #[ORM\Column(length: 3)]
    #[Groups([self::READ])]
    private string $currency;

    /** The number of units of the currency that the rate gives: 100 for the yen. */
    #[ORM\Column]
    #[Groups([self::READ])]
    private int $unit;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    private string $rate;

    public function __construct(\DateTimeImmutable $date, string $currency, int $unit, string $rate)
    {
        parent::__construct();
        $this->date = $date;
        $this->currency = $currency;
        $this->unit = $unit;
        $this->rate = $rate;
    }

    public function __toString(): string
    {
        return \sprintf('%s %s', $this->currency, $this->date->format('Y-m-d'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getUnit(): int
    {
        return $this->unit;
    }

    /** The price in dinars, for the number of units of getUnit(). */
    #[Groups([self::READ])]
    public function getRate(): float
    {
        return (float) $this->rate;
    }

    public function setRate(string $rate): static
    {
        $this->rate = $rate;

        return $this;
    }
}
