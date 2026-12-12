<?php

namespace App\Repository\Docs;

use App\Entity\Docs\ChangelogVersion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ChangelogVersion>
 */
class ChangelogVersionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChangelogVersion::class);
    }

    /**
     * @return list<ChangelogVersion> the newest version first
     */
    public function findNewestFirst(): array
    {
        $versions = $this->findAll();
        // SQL sorts "1.10.0" before "1.9.0": version_compare() compares the numbers.
        usort($versions, static fn (ChangelogVersion $a, ChangelogVersion $b): int => version_compare((string) $b->getVersion(), (string) $a->getVersion()));

        return $versions;
    }

    /** The highest version number, for example "1.3.0", or null when the table is empty. */
    public function findLatestVersion(): ?string
    {
        $numbers = $this->createQueryBuilder('v')->select('v.version')->getQuery()->getSingleColumnResult();
        usort($numbers, version_compare(...));

        return [] === $numbers ? null : (string) end($numbers);
    }
}
