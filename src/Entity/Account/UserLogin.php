<?php

namespace App\Entity\Account;

use App\Entity\BaseEntity;
use App\Repository\Account\UserLoginRepository;
use App\Service\Analytics\IpLocation;
use App\Service\Analytics\Traceable;
use Doctrine\ORM\Mapping as ORM;

/**
 * One attempt to log in to the site, successful or not. App\EventListener\LoginListener records it.
 *
 * A failed attempt with an unknown email address has no user: the identifier keeps the
 * address that was typed.
 */
#[ORM\Entity(repositoryClass: UserLoginRepository::class)]
#[ORM\Index(columns: ['logged_in_at'])]
class UserLogin extends BaseEntity implements Traceable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?User $user = null;

    /**
     * The email address typed in the login form.
     */
    #[ORM\Column(length: 180, nullable: true)]
    private ?string $identifier = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $loggedInAt = null;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column]
    private bool $successful = true;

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

    public function __construct()
    {
        parent::__construct();
        $this->loggedInAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getIdentifier(): ?string
    {
        return $this->identifier;
    }

    public function setIdentifier(?string $identifier): static
    {
        $this->identifier = null === $identifier ? null : mb_substr($identifier, 0, 180);

        return $this;
    }

    public function getLoggedInAt(): ?\DateTimeImmutable
    {
        return $this->loggedInAt;
    }

    public function setLoggedInAt(\DateTimeImmutable $loggedInAt): static
    {
        $this->loggedInAt = $loggedInAt;

        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): static
    {
        $this->ipAddress = $ipAddress;

        return $this;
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

    public function isSuccessful(): bool
    {
        return $this->successful;
    }

    public function setSuccessful(bool $successful): static
    {
        $this->successful = $successful;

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
}
