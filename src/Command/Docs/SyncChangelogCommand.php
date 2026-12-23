<?php

namespace App\Command\Docs;

use App\Repository\Docs\ChangelogVersionRepository;
use App\Service\Docs\ChangelogHistory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:docs:sync-changelog',
    description: 'Creates the changelog versions of App\Service\Docs\ChangelogHistory that are missing in the database.',
)]
final class SyncChangelogCommand
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ChangelogVersionRepository $versionRepository,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $created = [];
        foreach (ChangelogHistory::VERSIONS as $version => $data) {
            // An existing version is not changed: the administrators edit it in the back office.
            if (null !== $this->versionRepository->findOneBy(['version' => $version])) {
                continue;
            }

            $this->entityManager->persist(ChangelogHistory::createVersion($version, $data));
            $created[] = $version;
        }

        $this->entityManager->flush();

        $io->success([] === $created
            ? 'The changelog is up to date.'
            : \sprintf('Changelog versions created: %s.', implode(', ', $created)));

        return 0;
    }
}
