<?php

namespace App\Entity\Analytics;

use App\Entity\BaseEntity;
use App\Repository\Analytics\ArchivedVisitCountRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * The number of page visits, or of downloads of a file, that app:analytics:purge-traces deleted.
 *
 * The purge deletes the visits after 13 months, because they hold IP addresses. The counters of
 * the site (total of the visits since the start, downloads of each tool) add these numbers to
 * the visits that are still in the database, so that they never go down.
 */
#[ORM\Entity(repositoryClass: ArchivedVisitCountRepository::class)]
#[ORM\UniqueConstraint(columns: ['global_page', 'download'])]
class ArchivedVisitCount extends BaseEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** The same value as PageVisit::$globalPage, for example "/tools/geojson-maps/algeria-wilayas.geojson". */
    #[ORM\Column(length: 255)]
    private string $globalPage;

    #[ORM\Column]
    private bool $download;

    #[ORM\Column]
    private int $count = 0;

    public function __construct(string $globalPage, bool $download)
    {
        parent::__construct();
        $this->globalPage = $globalPage;
        $this->download = $download;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGlobalPage(): string
    {
        return $this->globalPage;
    }

    public function isDownload(): bool
    {
        return $this->download;
    }

    public function getCount(): int
    {
        return $this->count;
    }

    public function add(int $count): static
    {
        $this->count += $count;

        return $this;
    }
}
