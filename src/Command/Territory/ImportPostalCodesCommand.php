<?php

namespace App\Command\Territory;

use App\Entity\Territory\AlgerianPostalCode;
use App\Repository\Territory\AlgerianCommuneRepository;
use App\Repository\Territory\AlgerianPostalCodeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Creates the postal codes of resources/territory/postal-codes.tsv that are not in the database.
 * The existing ones are not changed: the corrections made in the back office stay.
 */
#[AsCommand('app:territory:import-postal-codes', 'Creates the missing postal codes, with their places and their communes')]
final readonly class ImportPostalCodesCommand
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AlgerianPostalCodeRepository $postalCodeRepository,
        private AlgerianCommuneRepository $communeRepository,
        #[Autowire('%kernel.project_dir%/resources/territory/postal-codes.tsv')]
        private string $file,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $communes = [];
        foreach ($this->communeRepository->findForApi() as $commune) {
            $communes[$commune->getWilaya()?->getCode().'/'.$commune->getSlug()] = $commune;
        }
        if ([] === $communes) {
            $io->error('The database has no commune with a code. Run app:territory:import-communes first.');

            return 1;
        }
        $existing = [];
        foreach ($this->postalCodeRepository->findAll() as $postalCode) {
            $existing[(string) $postalCode->getCode()] = true;
        }

        $created = 0;
        $missing = [];
        foreach (new \SplFileObject($this->file) as $line) {
            $line = rtrim($line, "\r\n");
            if ('' === $line || '#' === $line[0]) {
                continue;
            }
            [$code, $keys, $places] = explode("\t", $line, 3);
            if (isset($existing[$code])) {
                continue;
            }

            $postalCode = (new AlgerianPostalCode())->setCode($code)->setPlaces(explode('|', $places));
            foreach ('' === $keys ? [] : explode(',', $keys) as $key) {
                // The slug ends with the code of the wilaya when another commune has the same name.
                $commune = $communes[$key] ?? $communes[$key.'-'.substr($key, 0, 2)] ?? null;
                if (null === $commune) {
                    $missing[$key] = $key;
                    continue;
                }
                $postalCode->addCommune($commune);
            }
            $this->entityManager->persist($postalCode);
            ++$created;
        }
        $this->entityManager->flush();

        if ([] !== $missing) {
            $io->warning(\sprintf('%d communes are not in the database, so their postal codes have no commune: %s.', \count($missing), implode(', ', $missing)));
        }
        $io->success(\sprintf('%d postal codes created, %d in the database.', $created, $this->postalCodeRepository->count()));

        return 0;
    }
}
