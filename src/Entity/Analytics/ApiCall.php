<?php

namespace App\Entity\Analytics;

use App\Entity\Account\User;
use App\Entity\Api\ApiToken;
use App\Entity\BaseEntity;
use App\Repository\Analytics\ApiCallRepository;
use App\Service\Analytics\IpLocation;
use App\Service\Analytics\Traceable;
use Doctrine\ORM\Mapping as ORM;

/**
 * One call of the API, refused or not. App\EventListener\ApiCallListener records it.
 *
 * A call without a valid token has no token and no member: the status (401) and the
 * IP address show who tried.
 */
#[ORM\Entity(repositoryClass: ApiCallRepository::class)]
#[ORM\Index(columns: ['called_at'])]
#[ORM\Index(columns: ['service'])]
class ApiCall extends BaseEntity implements Traceable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 10)]
    private string $method;

    /**
     * The path and the query string, such as /api/v1/algerian-holidays/2027?type=national.
     */
    #[ORM\Column(length: 255)]
    private string $path;

    #[ORM\Column]
    private int $statusCode;

    /**
     * The slug of the service of the token, such as "holidays".
     */
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $service = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?ApiToken $token = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $member = null;

    /**
     * The time to build the response, in milliseconds.
     */
    #[ORM\Column(nullable: true)]
    private ?int $duration = null;

    #[ORM\Column(length: 45)]
    private string $ipAddress;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $userAgent = null;

    /**
     * ISO 3166-1 alpha-2 code of the country of the IP address, such as "DZ".
     */
    #[ORM\Column(length: 2, nullable: true)]
    private ?string $country = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $city = null;

    /**
     * The Internet service provider of the IP address.
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fai = null;

    #[ORM\Column]
    private \DateTimeImmutable $calledAt;

    public function __construct(string $method, string $path, int $statusCode, string $ipAddress, \DateTimeImmutable $calledAt)
    {
        parent::__construct();
        $this->method = $method;
        $this->path = mb_substr($path, 0, 255);
        $this->statusCode = $statusCode;
        $this->ipAddress = $ipAddress;
        $this->calledAt = $calledAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getService(): ?string
    {
        return $this->service;
    }

    public function getToken(): ?ApiToken
    {
        return $this->token;
    }

    /**
     * Sets the token, its service and its member.
     */
    public function setToken(?ApiToken $token): static
    {
        $this->token = $token;
        $this->service = $token?->getService()->getSlug();
        $this->member = $token?->getUser();

        return $this;
    }

    public function getMember(): ?User
    {
        return $this->member;
    }

    public function getDuration(): ?int
    {
        return $this->duration;
    }

    public function setDuration(?int $duration): static
    {
        $this->duration = $duration;

        return $this;
    }

    public function getIpAddress(): string
    {
        return $this->ipAddress;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): static
    {
        $this->userAgent = null === $userAgent ? null : mb_substr($userAgent, 0, 255);

        return $this;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function getFai(): ?string
    {
        return $this->fai;
    }

    public function setLocation(IpLocation $location): void
    {
        $this->country = $location->country;
        $this->city = $location->city;
        $this->fai = $location->fai;
    }

    public function getCalledAt(): \DateTimeImmutable
    {
        return $this->calledAt;
    }
}
