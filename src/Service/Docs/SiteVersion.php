<?php

namespace App\Service\Docs;

use App\Repository\Docs\ChangelogVersionRepository;
use Doctrine\DBAL\Exception as DBALException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * The highest version of the changelog, which the footer of every page shows.
 *
 * The number is cached, so that the pages do not query the database for it.
 * App\EventListener\ChangelogVersionCacheListener clears the cache when a version changes.
 */
final readonly class SiteVersion
{
    private const CACHE_KEY = 'latest';

    public function __construct(
        private ChangelogVersionRepository $versionRepository,
        #[Autowire(service: 'cache.site_version')]
        private CacheInterface $cache,
    ) {
    }

    public function getLatest(): ?string
    {
        try {
            return $this->cache->get(self::CACHE_KEY, $this->versionRepository->findLatestVersion(...));
        } catch (DBALException) {
            // The footer is also on the error pages: a database that does not answer, or a
            // table that the migration has not created yet, must not break the page.
            return null;
        }
    }

    public function clear(): void
    {
        $this->cache->delete(self::CACHE_KEY);
    }
}
