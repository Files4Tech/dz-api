<?php

namespace App\Service\Analytics;

use App\Repository\Analytics\ArchivedVisitCountRepository;
use App\Repository\Analytics\PageVisitRepository;
use Doctrine\DBAL\Exception as DBALException;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * The public counters: the visits of the footer and the downloads of the Tools pages.
 *
 * The numbers are cached for 15 seconds (pool cache.site_counters in config/packages/cache.yaml),
 * so that each page does not count the visits again. The visits of the administrators count
 * only in the visitors online (see PageVisitRepository).
 */
final readonly class SiteCounters
{
    /** A visitor who opened a page in the last 5 minutes is "online". */
    private const ONLINE_MINUTES = 5;

    public function __construct(
        private PageVisitRepository $visitRepository,
        private ArchivedVisitCountRepository $archiveRepository,
        private ClockInterface $clock,
        #[Autowire(service: 'cache.site_counters')]
        private CacheInterface $cache,
    ) {
    }

    /**
     * @return array{total: int, today: int, online: int}|null null when the database does not answer
     */
    public function getVisits(): ?array
    {
        try {
            return $this->cache->get('visits', function (ItemInterface $item): array {
                $now = $this->clock->now();

                return [
                    // The purge deletes the visits after 13 months: the archive keeps their number.
                    'total' => $this->archiveRepository->sumPageVisits() + $this->visitRepository->countPages(),
                    'today' => $this->visitRepository->countSince($now->modify('today')),
                    'online' => $this->visitRepository->countOnlineVisitorsSince($now->modify(\sprintf('-%d minutes', self::ONLINE_MINUTES))),
                ];
            });
        } catch (DBALException) {
            // The footer is also on the error pages: a database that does not answer must not break them.
            return null;
        }
    }

    /**
     * The downloads of the files of one tool since the start.
     *
     * @param string $prefix The start of the path of the files, for example "/tools/svg-maps/"
     */
    public function getDownloads(string $prefix): ?int
    {
        try {
            return $this->cache->get('downloads'.str_replace('/', '.', $prefix), fn (): int => $this->archiveRepository->sumDownloadsUnder($prefix) + $this->visitRepository->countDownloadsUnder($prefix));
        } catch (DBALException) {
            return null;
        }
    }
}
