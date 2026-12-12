<?php

namespace App\Entity\Analytics;

use App\Entity\Account\User;
use App\Entity\BaseEntity;
use App\Enum\Analytics\DeviceType;
use App\Enum\Analytics\VisitorType;
use App\Repository\Analytics\PageVisitRepository;
use App\Service\Analytics\IpLocation;
use App\Service\Analytics\Traceable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One visit of a page of the public site, or one download of a file of the Tools pages.
 * App\EventListener\PageVisitListener records it.
 */
#[ORM\Entity(repositoryClass: PageVisitRepository::class)]
#[ORM\Index(columns: ['visited_at'])]
#[ORM\Index(columns: ['page'])]
#[ORM\Index(columns: ['global_page'])]
class PageVisit extends BaseEntity implements Traceable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Exact path of the page, without the query string, for example "/fr/docs/holidays". */
    #[ORM\Column(length: 255)]
    private string $page;

    /** Path without the locale, the same for every language, for example "/docs/holidays". */
    #[ORM\Column(length: 255)]
    private string $globalPage;

    /** Name of the route without the locale suffix, for example "app_docs_service". */
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $route = null;

    #[ORM\Column(length: 5, nullable: true)]
    private ?string $locale = null;

    #[ORM\Column(length: 45)]
    private string $ipAddress;

    /**
     * The visits of the bots count in no counter and no statistic.
     * The default value is for the visits recorded before this column: the bots were left out.
     */
    #[ORM\Column(length: 20, options: ['default' => 'human'])]
    private VisitorType $visitorType = VisitorType::Human;

    /** For example "Googlebot". Null for a human. */
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $botName = null;

    /** Null for a bot, and for the visits recorded before this column. */
    #[ORM\Column(length: 20, nullable: true)]
    private ?DeviceType $device = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $browser = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $operatingSystem = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $userAgent = null;

    /** Host of the previous page, for example "www.google.com". Null for a direct visit. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $referrer = null;

    /** ISO 3166-1 alpha-2 code, for example "DZ". Null when App\Service\Analytics\IpLocator finds nothing. */
    #[ORM\Column(length: 2, nullable: true)]
    private ?string $country = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $city = null;

    /** Internet service provider (fournisseur d'accès à Internet). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fai = null;

    #[ORM\Column]
    private \DateTimeImmutable $visitedAt;

    /**
     * The member who opened the page, when logged in.
     */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $member = null;

    /**
     * True for the download of a file, such as the GeoJSON map of the wilayas.
     */
    #[ORM\Column]
    private bool $download = false;

    /**
     * True when a logged-in administrator opened the page. These visits count only in the
     * visitors online of the footer, not in the other counters and statistics.
     */
    #[ORM\Column(options: ['default' => false])]
    private bool $admin = false;

    public function __construct(string $page, string $ipAddress, \DateTimeImmutable $visitedAt)
    {
        parent::__construct();
        $this->page = $page;
        $this->globalPage = $page;
        $this->ipAddress = $ipAddress;
        $this->visitedAt = $visitedAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPage(): string
    {
        return $this->page;
    }

    public function getGlobalPage(): string
    {
        return $this->globalPage;
    }

    public function setGlobalPage(string $globalPage): static
    {
        $this->globalPage = $globalPage;

        return $this;
    }

    public function getRoute(): ?string
    {
        return $this->route;
    }

    public function setRoute(?string $route): static
    {
        $this->route = $route;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(?string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getIpAddress(): string
    {
        return $this->ipAddress;
    }

    public function getVisitorType(): VisitorType
    {
        return $this->visitorType;
    }

    public function setVisitorType(VisitorType $visitorType): static
    {
        $this->visitorType = $visitorType;

        return $this;
    }

    public function getBotName(): ?string
    {
        return $this->botName;
    }

    public function setBotName(?string $botName): static
    {
        $this->botName = $botName;

        return $this;
    }

    public function getDevice(): ?DeviceType
    {
        return $this->device;
    }

    public function setDevice(?DeviceType $device): static
    {
        $this->device = $device;

        return $this;
    }

    public function getBrowser(): ?string
    {
        return $this->browser;
    }

    public function setBrowser(?string $browser): static
    {
        $this->browser = $browser;

        return $this;
    }

    public function getOperatingSystem(): ?string
    {
        return $this->operatingSystem;
    }

    public function setOperatingSystem(?string $operatingSystem): static
    {
        $this->operatingSystem = $operatingSystem;

        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): static
    {
        $this->userAgent = $userAgent;

        return $this;
    }

    public function getReferrer(): ?string
    {
        return $this->referrer;
    }

    public function setReferrer(?string $referrer): static
    {
        $this->referrer = $referrer;

        return $this;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function setCountry(?string $country): static
    {
        $this->country = $country;

        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getFai(): ?string
    {
        return $this->fai;
    }

    public function setFai(?string $fai): static
    {
        $this->fai = $fai;

        return $this;
    }

    public function getVisitedAt(): \DateTimeImmutable
    {
        return $this->visitedAt;
    }

    public function getMember(): ?User
    {
        return $this->member;
    }

    public function setMember(?User $member): static
    {
        $this->member = $member;

        return $this;
    }

    public function isDownload(): bool
    {
        return $this->download;
    }

    public function setDownload(bool $download): static
    {
        $this->download = $download;

        return $this;
    }

    public function isAdmin(): bool
    {
        return $this->admin;
    }

    public function setAdmin(bool $admin): static
    {
        $this->admin = $admin;

        return $this;
    }

    public function setLocation(IpLocation $location): void
    {
        $this->country = $location->country;
        $this->city = $location->city;
        $this->fai = $location->fai;
    }
}
