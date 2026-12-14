<?php

namespace App\Command\Territory;

use App\Entity\Territory\AlgerianCommune;
use App\Entity\Territory\AlgerianDaira;
use App\Entity\Territory\AlgerianWilaya;
use App\Repository\Territory\AlgerianCommuneRepository;
use App\Repository\Territory\AlgerianDairaRepository;
use App\Repository\Territory\AlgerianWilayaRepository;
use App\Service\Territory\Division2026;
use App\Service\Territory\TerritoryIdentifiers;
use App\Service\Territory\TerritoryUnit;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\String\Slugger\SluggerInterface;

#[AsCommand(
    name: 'app:territory:apply-2026-division',
    description: 'Moves the database from 58 to 69 wilayas (law 26-06 of 4 April 2026): creates the 11 wilayas, moves their daïras and their communes, and gives them new codes. It can run again: what is already moved does not change.',
)]
final class ApplyDivision2026Command
{
    /** @var list<string> */
    private array $missing = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AlgerianWilayaRepository $wilayaRepository,
        private readonly AlgerianDairaRepository $dairaRepository,
        private readonly AlgerianCommuneRepository $communeRepository,
        private readonly TerritoryIdentifiers $identifiers,
        private readonly SluggerInterface $slugger,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Shows the changes without saving them')] bool $dryRun = false,
    ): int {
        $this->missing = [];
        /** @var array<string, AlgerianWilaya> $wilayas */
        $wilayas = [];
        foreach ($this->wilayaRepository->findAll() as $wilaya) {
            $wilayas[(string) $wilaya->getCode()] = $wilaya;
        }

        $moved = [];
        $changedWilayas = [];
        $rows = [];
        foreach (Division2026::WILAYAS as $number => $division) {
            $code = (string) $number;
            $from = $wilayas[$division['from']] ?? null;
            if (null === $from) {
                $this->missing[] = \sprintf('the wilaya %s', $division['from']);
                continue;
            }
            $wilaya = $wilayas[$code] ??= $this->createWilaya($code, $division['nameFr'], $division['nameAr']);

            $dairas = [];
            foreach ($division['dairas'] as $name) {
                if (null !== $this->find($this->dairaRepository, $wilaya, $name)) {
                    continue;
                }
                $daira = $this->find($this->dairaRepository, $from, $name);
                if (null === $daira) {
                    $this->missing[] = \sprintf('the daïra %s of the wilaya %s', $name, $division['from']);
                    continue;
                }
                $dairas[] = $daira;
            }

            $communes = [];
            foreach ($dairas as $daira) {
                array_push($communes, ...$daira->getCommunes());
                $daira->setWilaya($wilaya);
            }
            if (Division2026::NEW_DAIRA['wilaya'] === $code) {
                $newCommunes = $this->moveToNewDaira($from, $wilaya);
                if ([] !== $newCommunes) {
                    array_push($communes, ...$newCommunes);
                    $dairas[] = $newCommunes[0]->getDaira();
                }
            }

            if ([] !== $dairas) {
                $changedWilayas[$division['from']] = $from;
                foreach ([...$dairas, ...$communes] as $unit) {
                    $this->clearCode($unit, $division['from'], $code);
                    $moved[] = $unit;
                }
                $rows[] = [$code, $division['nameFr'], $division['from'], \count($dairas), \count($communes)];
                $wilaya->setChefLieu($wilaya->getChefLieu() ?? $this->findChefLieu($communes, $code, $division['chefLieu']));
            }
        }

        if ([] !== $this->missing) {
            $io->error('Nothing is changed, because the database does not have: '.implode(', ', $this->missing).'. Check their names and their slugs in the back office.');

            return 1;
        }
        if ([] === $moved) {
            $io->success('The database already has the 69 wilayas.');

            return 0;
        }

        $this->identifiers->complete($moved);
        // These figures were those of the wilaya before its division.
        foreach ($changedWilayas as $wilaya) {
            $wilaya->setArea(null)->setPopulation(null)->setPopulationYear(null);
        }

        $io->table(['Code', 'Wilaya', 'From', 'Daïras', 'Communes'], $rows);
        $io->note('The area and the population of these wilayas become empty: '.implode(', ', $changedWilayas).'.');
        if ($dryRun) {
            $io->warning('Nothing is saved: this is a test. Run the command without --dry-run to save the changes.');

            return 0;
        }
        $this->entityManager->flush();
        $io->success(\sprintf(
            '%d wilayas, %d daïras and %d communes in the database.',
            $this->wilayaRepository->count(),
            $this->dairaRepository->count(),
            $this->communeRepository->count(),
        ));

        return 0;
    }

    private function createWilaya(string $code, string $nameFr, string $nameAr): AlgerianWilaya
    {
        $wilaya = (new AlgerianWilaya())
            ->setCode($code)
            ->setNameFr($nameFr)
            ->setNameEn($nameFr)
            ->setNameAr($nameAr);
        $this->entityManager->persist($wilaya);

        return $wilaya;
    }

    /**
     * Finds a daïra or a commune of a wilaya by its slug, because the names can be corrected in the
     * back office, then by its name, because the rows created before the slugs can have none.
     *
     * @return ($repository is AlgerianDairaRepository ? AlgerianDaira|null : AlgerianCommune|null)
     */
    private function find(AlgerianDairaRepository|AlgerianCommuneRepository $repository, AlgerianWilaya $wilaya, string $name): AlgerianDaira|AlgerianCommune|null
    {
        if (null === $wilaya->getId()) {
            return null;
        }
        $slug = $this->slugger->slug($name)->lower()->toString();

        return $repository->findOneBy(['wilaya' => $wilaya, 'slug' => [$slug, $slug.'-'.$wilaya->getCode()]])
            ?? $repository->findOneBy(['wilaya' => $wilaya, 'nameFr' => $name]);
    }

    /**
     * @return list<AlgerianCommune> the communes that move, in their new daïra
     */
    private function moveToNewDaira(AlgerianWilaya $from, AlgerianWilaya $wilaya): array
    {
        ['nameFr' => $nameFr, 'nameAr' => $nameAr, 'communes' => $names] = Division2026::NEW_DAIRA;

        $communes = [];
        foreach ($names as $name) {
            if (null !== $this->find($this->communeRepository, $wilaya, $name)) {
                continue;
            }
            $commune = $this->find($this->communeRepository, $from, $name);
            if (null === $commune) {
                $this->missing[] = \sprintf('the commune %s of the wilaya %s', $name, $from->getCode());
                continue;
            }
            $communes[] = $commune;
        }
        if ([] === $communes) {
            return [];
        }

        $daira = $this->find($this->dairaRepository, $wilaya, $nameFr);
        if (null === $daira) {
            $daira = (new AlgerianDaira())->setNameFr($nameFr)->setNameEn($nameFr)->setNameAr($nameAr)->setWilaya($wilaya);
            $this->entityManager->persist($daira);
        }
        foreach ($communes as $commune) {
            $commune->setDaira($daira);
        }

        return $communes;
    }

    /**
     * @param list<AlgerianCommune> $communes the communes that this run moves to the wilaya
     */
    private function findChefLieu(array $communes, string $wilayaCode, string $name): ?AlgerianCommune
    {
        $slug = $this->slugger->slug($name)->lower()->toString();

        return array_find($communes, static fn (AlgerianCommune $commune): bool => $commune->getNameFr() === $name || \in_array($commune->getSlug(), [$slug, $slug.'-'.$wilayaCode], true));
    }

    /**
     * TerritoryIdentifiers gives a new code. The slug stays, except the number of the old
     * wilaya at its end, for example "sidi-ameur-28".
     */
    private function clearCode(TerritoryUnit $unit, string $oldWilayaCode, string $newWilayaCode): void
    {
        $unit->setCode(null);
        $slug = (string) $unit->getSlug();
        if (str_ends_with($slug, '-'.$oldWilayaCode)) {
            $unit->setSlug(substr($slug, 0, -2).$newWilayaCode);
        }
    }
}
