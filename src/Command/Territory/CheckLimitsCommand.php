<?php

namespace App\Command\Territory;

use App\Repository\Territory\AlgerianCommuneRepository;
use App\Service\Territory\CommuneLocator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:territory:check-limits', 'Checks that the locate API finds in the database each commune that has limits')]
final readonly class CheckLimitsCommand
{
    public function __construct(
        private CommuneLocator $locator,
        private AlgerianCommuneRepository $repository,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $count = 0;
        $missing = [];
        foreach ($this->locator->communes() as ['wilaya' => $wilaya, 'slug' => $slug]) {
            ++$count;
            if (null === $this->repository->findOneInWilaya($wilaya, $slug)) {
                $missing[] = \sprintf('%s (wilaya %s)', $slug, $wilaya);
            }
        }

        if ([] !== $missing) {
            $io->listing($missing);
            $io->error(\sprintf('%d of the %d communes are not in the database with this slug.', \count($missing), $count));

            return 1;
        }
        $io->success(\sprintf('The %d communes that have limits are in the database.', $count));

        return 0;
    }
}
