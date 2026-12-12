<?php

namespace App\EventListener;

use App\Entity\Docs\ChangelogVersion;
use App\Service\Docs\SiteVersion;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;

/**
 * Clears the cached site version when a changelog version is added, changed or deleted.
 */
#[AsEntityListener(event: Events::postPersist, method: 'clear', entity: ChangelogVersion::class)]
#[AsEntityListener(event: Events::postUpdate, method: 'clear', entity: ChangelogVersion::class)]
#[AsEntityListener(event: Events::postRemove, method: 'clear', entity: ChangelogVersion::class)]
final readonly class ChangelogVersionCacheListener
{
    public function __construct(
        private SiteVersion $siteVersion,
    ) {
    }

    public function clear(): void
    {
        $this->siteVersion->clear();
    }
}
