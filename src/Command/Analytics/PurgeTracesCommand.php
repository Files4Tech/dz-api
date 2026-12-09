<?php

namespace App\Command\Analytics;

use App\Entity\Account\UserLogin;
use App\Entity\Analytics\ApiCall;
use App\Entity\Analytics\PageVisit;
use App\Repository\Newsletter\NewsletterSubscriberRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * The traces hold IP addresses, which are personal data: they are not kept forever.
 * Run this command every day, for example with cron:
 *
 *     30 3 * * * cd ~/dz-api && php bin/console app:analytics:purge-traces
 */
#[AsCommand(
    name: 'app:analytics:purge-traces',
    description: 'Deletes the page visits, the logins and the API calls that are older than a number of days, and the newsletter subscriptions that were never confirmed.',
)]
final class PurgeTracesCommand
{
    /**
     * The date field of each trace.
     */
    private const TRACES = [
        PageVisit::class => 'visitedAt',
        UserLogin::class => 'loggedInAt',
        ApiCall::class => 'calledAt',
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock,
        private readonly NewsletterSubscriberRepository $subscriberRepository,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Number of days to keep, 395 by default (13 months)')] int $days = 395,
    ): int {
        if ($days < 1) {
            $io->error('Keep at least 1 day.');

            return 1;
        }

        $before = $this->clock->now()->modify(\sprintf('-%d days', $days));
        $rows = [];
        foreach (self::TRACES as $class => $field) {
            $deleted = $this->entityManager->createQueryBuilder()
                ->delete($class, 'trace')
                ->where(\sprintf('trace.%s < :before', $field))
                ->setParameter('before', $before)
                ->getQuery()
                ->execute();
            $rows[] = [substr($class, strrpos($class, '\\') + 1), $deleted];
        }

        // Without a click on the confirmation link within a week, the address gave no consent.
        $rows[] = ['NewsletterSubscriber (unconfirmed)', $this->subscriberRepository->deleteUnconfirmedBefore($this->clock->now()->modify('-7 days'))];

        $io->table(['Trace', 'Deleted'], $rows);
        $io->success(\sprintf('The traces before %s are deleted.', $before->format('Y-m-d H:i')));

        return 0;
    }
}
