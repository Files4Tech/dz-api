<?php

namespace App\Command\Analytics;

use App\Entity\Account\UserLogin;
use App\Entity\Analytics\ApiCall;
use App\Entity\Analytics\PageVisit;
use App\Entity\Contact\ContactMessage;
use App\Repository\Account\UserRepository;
use App\Repository\Analytics\ArchivedVisitCountRepository;
use App\Repository\Analytics\PageVisitRepository;
use App\Repository\Newsletter\NewsletterSubscriberRepository;
use App\Service\Account\RegistrationMailer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * The traces hold IP addresses, which are personal data: they are not kept forever.
 * Run this command every day, for example with cron:
 *
 *     30 3 * * * cd ~/dz-api && php bin/console app:analytics:purge-traces
 */
#[AsCommand(
    name: 'app:analytics:purge-traces',
    description: 'Deletes the page visits, the logins and the API calls that are older than a number of days, the newsletter subscriptions and the accounts that were never confirmed, and the contact messages older than 3 years.',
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
        private readonly UserRepository $userRepository,
        private readonly RegistrationMailer $registrationMailer,
        private readonly LoggerInterface $logger,
        private readonly PageVisitRepository $pageVisitRepository,
        private readonly ArchivedVisitCountRepository $archivedVisitCountRepository,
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
        // In one transaction: the visits that the counters keep are the visits that are deleted.
        $this->entityManager->wrapInTransaction(function () use ($before, &$rows): void {
            $this->archivePageVisits($before);
            foreach (self::TRACES as $class => $field) {
                $deleted = $this->entityManager->createQueryBuilder()
                    ->delete($class, 'trace')
                    ->where(\sprintf('trace.%s < :before', $field))
                    ->setParameter('before', $before)
                    ->getQuery()
                    ->execute();
                $rows[] = [substr($class, strrpos($class, '\\') + 1), $deleted];
            }
        });

        // Without a click on the confirmation link within a week, the address gave no consent.
        $rows[] = ['NewsletterSubscriber (unconfirmed)', $this->subscriberRepository->deleteUnconfirmedBefore($this->clock->now()->modify('-7 days'))];

        // The privacy policy (templates/legal/privacy/) promises these periods: change both together.
        $rows[] = ['User (unconfirmed)', $this->deleteUnverifiedAccounts()];

        $rows[] = ['ContactMessage (3 years)', $this->entityManager->createQueryBuilder()
            ->delete(ContactMessage::class, 'message')
            ->where('message.createdAt < :before')
            ->setParameter('before', $this->clock->now()->modify('-3 years'))
            ->getQuery()
            ->execute()];

        $io->table(['Trace', 'Deleted'], $rows);
        $io->success(\sprintf('The traces before %s are deleted.', $before->format('Y-m-d H:i')));

        return 0;
    }

    /**
     * Keeps the number of visits of each page before they are deleted: the counters of the
     * footer and of the Tools pages count since the start (App\Service\Analytics\SiteCounters).
     */
    private function archivePageVisits(\DateTimeImmutable $before): void
    {
        foreach ($this->pageVisitRepository->countByGlobalPageBefore($before) as $row) {
            $this->archivedVisitCountRepository->add($row['globalPage'], $row['download'], $row['visits']);
        }
        $this->entityManager->flush();
    }

    /**
     * Deletes the accounts whose address was not confirmed within 7 days, and tells each
     * member by email. The logins of the account are deleted by the foreign keys (ON DELETE CASCADE).
     */
    private function deleteUnverifiedAccounts(): int
    {
        $users = $this->userRepository->findUnverifiedCreatedBefore($this->clock->now()->modify('-7 days'));
        foreach ($users as $user) {
            try {
                $this->registrationMailer->sendDeletionNotice($user);
            } catch (TransportExceptionInterface $exception) {
                // An address that does not work must not keep the account.
                $this->logger->warning('The deletion notice of an unconfirmed account could not be sent: {message}', ['message' => $exception->getMessage()]);
            }
            $this->entityManager->remove($user);
        }
        $this->entityManager->flush();

        return \count($users);
    }
}
