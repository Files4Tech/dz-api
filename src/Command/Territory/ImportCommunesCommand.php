<?php

namespace App\Command\Territory;

use App\Entity\Territory\AlgerianCommune;
use App\Entity\Territory\AlgerianDaira;
use App\Entity\Territory\AlgerianWilaya;
use App\Repository\Territory\AlgerianCommuneRepository;
use App\Repository\Territory\AlgerianDairaRepository;
use App\Repository\Territory\AlgerianWilayaRepository;
use App\Service\Territory\TerritoryIdentifiers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:territory:import-communes',
    description: 'Creates the missing wilayas, daïras and communes of Algeria from a CSV file with one row per commune, links the communes without a daïra to their daïra, and gives a code and a slug to the daïras and the communes without one. The names of the existing rows are not changed.',
)]
final class ImportCommunesCommand
{
    /**
     * Columns of the CSV file. Each column accepts several names, so that the file of
     * https://github.com/othmanus/algeria-cities can be imported without changes.
     */
    private const COLUMNS = [
        'wilaya_code' => ['wilaya_code'],
        'wilaya_name_fr' => ['wilaya_name_fr', 'wilaya_name_ascii'],
        'wilaya_name_ar' => ['wilaya_name_ar', 'wilaya_name'],
        'daira_name_fr' => ['daira_name_fr', 'daira_name_ascii'],
        'daira_name_ar' => ['daira_name_ar', 'daira_name'],
        'commune_name_fr' => ['commune_name_fr', 'commune_name_ascii'],
        'commune_name_ar' => ['commune_name_ar', 'commune_name'],
    ];

    /** English names that differ from the French names. The other names are the same in both languages. */
    private const ENGLISH_WILAYA_NAMES = ['16' => 'Algiers'];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AlgerianWilayaRepository $wilayaRepository,
        private readonly AlgerianCommuneRepository $communeRepository,
        private readonly AlgerianDairaRepository $dairaRepository,
        private readonly TerritoryIdentifiers $identifiers,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Path of the CSV file (UTF-8, with a header line)')] string $file,
    ): int {
        $handle = is_readable($file) ? fopen($file, 'r') : false;
        if (false === $handle) {
            $io->error(\sprintf('The file "%s" cannot be read.', $file));

            return 1;
        }

        $header = array_map(static fn (?string $name): string => trim((string) $name, " \u{FEFF}"), fgetcsv($handle, escape: '') ?: []);
        $positions = [];
        foreach (self::COLUMNS as $column => $names) {
            $found = array_values(array_intersect($names, $header));
            if ([] === $found) {
                $io->error(\sprintf('The column "%s" is missing. Accepted names: %s.', $column, implode(', ', $names)));

                return 1;
            }
            $positions[$column] = array_search($found[0], $header, true);
        }

        /** @var array<string, AlgerianWilaya> $wilayas */
        $wilayas = [];
        foreach ($this->wilayaRepository->findAll() as $wilaya) {
            $wilayas[(string) $wilaya->getCode()] = $wilaya;
        }
        $createdDairas = 0;
        $createdCommunes = 0;
        $linkedCommunes = 0;
        $line = 1;

        while (false !== ($row = fgetcsv($handle, escape: ''))) {
            ++$line;
            if ([null] === $row) {
                continue;
            }
            $value = static fn (string $column): string => trim((string) ($row[$positions[$column]] ?? ''));

            $code = str_pad($value('wilaya_code'), 2, '0', \STR_PAD_LEFT);
            $names = [$value('daira_name_fr'), $value('daira_name_ar'), $value('commune_name_fr'), $value('commune_name_ar')];
            if (!preg_match('/^\d{2}$/', $code) || \in_array('', $names, true)) {
                $io->warning(\sprintf('Line %d is skipped: a code or a name is missing.', $line));
                continue;
            }

            $wilaya = $wilayas[$code] ??= $this->createWilaya($code, $value('wilaya_name_fr'), $value('wilaya_name_ar'));

            $daira = $wilaya->getDairas()->findFirst(static fn (int $key, AlgerianDaira $daira): bool => $daira->getNameFr() === $value('daira_name_fr'));
            if (null === $daira) {
                $daira = (new AlgerianDaira())
                    ->setNameFr($value('daira_name_fr'))
                    ->setNameEn($value('daira_name_fr'))
                    ->setNameAr($value('daira_name_ar'));
                $wilaya->addDaira($daira);
                $this->entityManager->persist($daira);
                ++$createdDairas;
            }

            // The names of the existing communes are not updated, and a commune that has
            // a daïra keeps it: the corrections made in the back office stay.
            $commune = $wilaya->getCommunes()->findFirst(static fn (int $key, AlgerianCommune $commune): bool => $commune->getNameFr() === $value('commune_name_fr'));
            if (null === $commune) {
                $commune = (new AlgerianCommune())
                    ->setNameFr($value('commune_name_fr'))
                    ->setNameEn($value('commune_name_fr'))
                    ->setNameAr($value('commune_name_ar'));
                $wilaya->addCommune($commune);
                $daira->addCommune($commune);
                $this->entityManager->persist($commune);
                ++$createdCommunes;
            } elseif (null === $commune->getDaira()) {
                $daira->addCommune($commune);
                ++$linkedCommunes;
            }
        }
        fclose($handle);

        // One call for all the wilayas: the slugs given in this call are not in the database yet.
        $units = [];
        foreach ($wilayas as $wilaya) {
            array_push($units, ...$wilaya->getDairas(), ...$wilaya->getCommunes());
        }
        $this->identifiers->complete($units);

        $withoutChefLieu = [];
        foreach ($wilayas as $wilaya) {
            $wilaya->setChefLieu($wilaya->getChefLieu() ?? $this->findChefLieu($wilaya));
            if (null === $wilaya->getChefLieu()) {
                $withoutChefLieu[] = $wilaya->getCode();
            }
        }

        $this->entityManager->flush();

        $io->success(\sprintf(
            '%d wilayas, %d daïras and %d communes in the database: %d daïras created, %d communes created, %d communes linked to their daïra.',
            \count($wilayas),
            $this->dairaRepository->count(),
            $this->communeRepository->count(),
            $createdDairas,
            $createdCommunes,
            $linkedCommunes,
        ));
        $withoutDaira = $this->communeRepository->count(['daira' => null]);
        if ($withoutDaira > 0) {
            $io->warning(\sprintf('%d communes have no daïra: they are not in the file. Choose their daïra in the back office, in Territoire > Communes.', $withoutDaira));
        }
        if ([] !== $withoutChefLieu) {
            $io->note(\sprintf('No chef-lieu was found for the wilayas %s. Choose it in the back office, in Territoire > Wilayas.', implode(', ', $withoutChefLieu)));
        }

        return 0;
    }

    private function createWilaya(string $code, string $nameFr, string $nameAr): AlgerianWilaya
    {
        $wilaya = (new AlgerianWilaya())
            ->setCode($code)
            ->setNameFr($nameFr)
            ->setNameEn(self::ENGLISH_WILAYA_NAMES[$code] ?? $nameFr)
            ->setNameAr($nameAr);
        $this->entityManager->persist($wilaya);

        return $wilaya;
    }

    /**
     * The chef-lieu has the name of the wilaya in most cases, for example the commune of Oran.
     */
    private function findChefLieu(AlgerianWilaya $wilaya): ?AlgerianCommune
    {
        $name = mb_strtolower((string) $wilaya->getNameFr());

        return $wilaya->getCommunes()->findFirst(static fn (int $key, AlgerianCommune $commune): bool => mb_strtolower((string) $commune->getNameFr()) === $name);
    }
}
