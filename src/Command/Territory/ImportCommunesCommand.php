<?php

namespace App\Command\Territory;

use App\Entity\Territory\AlgerianCommune;
use App\Entity\Territory\AlgerianWilaya;
use App\Repository\Territory\AlgerianCommuneRepository;
use App\Repository\Territory\AlgerianWilayaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:territory:import-communes',
    description: 'Creates the missing wilayas and communes of Algeria from a CSV file with one row per commune. Existing rows are not changed.',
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
        'commune_name_fr' => ['commune_name_fr', 'commune_name_ascii'],
        'commune_name_ar' => ['commune_name_ar', 'commune_name'],
    ];

    /** English names that differ from the French names. The other names are the same in both languages. */
    private const ENGLISH_WILAYA_NAMES = ['16' => 'Algiers'];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AlgerianWilayaRepository $wilayaRepository,
        private readonly AlgerianCommuneRepository $communeRepository,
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
        $createdCommunes = 0;
        $line = 1;

        while (false !== ($row = fgetcsv($handle, escape: ''))) {
            ++$line;
            if ([null] === $row) {
                continue;
            }
            $value = static fn (string $column): string => trim((string) ($row[$positions[$column]] ?? ''));

            $code = str_pad($value('wilaya_code'), 2, '0', \STR_PAD_LEFT);
            if (!preg_match('/^\d{2}$/', $code) || '' === $value('commune_name_fr') || '' === $value('commune_name_ar')) {
                $io->warning(\sprintf('Line %d is skipped: a code or a name is missing.', $line));
                continue;
            }

            $wilaya = $wilayas[$code] ??= $this->createWilaya($code, $value('wilaya_name_fr'), $value('wilaya_name_ar'));

            // Existing communes are not updated: the corrections made in the back office stay.
            $exists = $wilaya->getCommunes()->exists(static fn (int $key, AlgerianCommune $commune): bool => $commune->getNameFr() === $value('commune_name_fr'));
            if (!$exists) {
                $commune = (new AlgerianCommune())
                    ->setNameFr($value('commune_name_fr'))
                    ->setNameEn($value('commune_name_fr'))
                    ->setNameAr($value('commune_name_ar'));
                $wilaya->addCommune($commune);
                $this->entityManager->persist($commune);
                ++$createdCommunes;
            }
        }
        fclose($handle);

        $withoutChefLieu = [];
        foreach ($wilayas as $wilaya) {
            $wilaya->setChefLieu($wilaya->getChefLieu() ?? $this->findChefLieu($wilaya));
            if (null === $wilaya->getChefLieu()) {
                $withoutChefLieu[] = $wilaya->getCode();
            }
        }

        $this->entityManager->flush();

        $io->success(\sprintf('%d wilayas and %d communes in the database: %d communes created.', \count($wilayas), $this->communeRepository->count(), $createdCommunes));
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
