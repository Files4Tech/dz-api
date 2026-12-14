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
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\String\Slugger\SluggerInterface;

#[AsCommand(
    name: 'app:territory:import-communes',
    description: 'Creates the missing wilayas, daïras and communes of Algeria from a CSV file with one row per commune, links the communes without a daïra to their daïra, and gives a code and a slug to the daïras and the communes without one. The names of the existing rows are not changed.',
)]
final class ImportCommunesCommand
{
    /**
     * Columns of the CSV file. Each column accepts several names, so that the file of
     * https://github.com/othmanus/algeria-cities can be imported without changes. That file
     * follows the division of 2019: Division2026 gives the new wilaya of its rows.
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

    /** The names that the file abbreviates. */
    private const FULL_COMMUNE_NAMES = ['B. B. Arreridj' => 'Bordj Bou Arreridj'];

    /** The communes that are a chef-lieu and have another name than their wilaya. */
    private const CHEFS_LIEUX = [
        '16' => 'Alger Centre',
        '53' => 'Ain Salah',
        '54' => 'Ain Guezzam',
        '57' => "El-M'ghaier",
        '58' => 'El Meniaa',
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AlgerianWilayaRepository $wilayaRepository,
        private readonly AlgerianCommuneRepository $communeRepository,
        private readonly AlgerianDairaRepository $dairaRepository,
        private readonly TerritoryIdentifiers $identifiers,
        private readonly SluggerInterface $slugger,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Path of the CSV file (UTF-8, with a header line)')] string $file,
        #[Option('Shows what the import would create, without saving it')] bool $dryRun = false,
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
        $createdNames = [];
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

            [$dairaFr, $dairaAr] = [$value('daira_name_fr'), $value('daira_name_ar')];
            [$wilayaFr, $wilayaAr] = [$value('wilaya_name_fr'), $value('wilaya_name_ar')];
            $newCode = Division2026::findWilayaCode($code, $dairaFr, $value('commune_name_fr'));
            if (null !== $newCode) {
                if (($wilayas[$code] ?? null)?->getCommunes()->exists(static fn (int $key, AlgerianCommune $commune): bool => $commune->getNameFr() === $value('commune_name_fr'))) {
                    $io->error('The database still has the 58 wilayas of 2019. Run app:territory:apply-2026-division first, then this command again.');

                    return 1;
                }
                if (Division2026::isInNewDaira($code, $dairaFr, $value('commune_name_fr'))) {
                    [$dairaFr, $dairaAr] = [Division2026::NEW_DAIRA['nameFr'], Division2026::NEW_DAIRA['nameAr']];
                }
                $code = $newCode;
                [$wilayaFr, $wilayaAr] = [Division2026::WILAYAS[(int) $code]['nameFr'], Division2026::WILAYAS[(int) $code]['nameAr']];
            }

            $wilaya = $wilayas[$code] ??= $this->createWilaya($code, $wilayaFr, $wilayaAr);

            $daira = $wilaya->getDairas()->findFirst(static fn (int $key, AlgerianDaira $daira): bool => $daira->getNameFr() === $dairaFr);
            if (null === $daira) {
                $daira = (new AlgerianDaira())
                    ->setNameFr($dairaFr)
                    ->setNameEn($dairaFr)
                    ->setNameAr($dairaAr);
                $wilaya->addDaira($daira);
                $this->entityManager->persist($daira);
                ++$createdDairas;
                $createdNames[] = \sprintf('daïra %s (%s)', $dairaFr, $code);
            }

            // The names of the existing communes are not updated, and a commune that has
            // a daïra keeps it: the corrections made in the back office stay.
            $communeFr = self::FULL_COMMUNE_NAMES[$value('commune_name_fr')] ?? $value('commune_name_fr');
            $commune = $wilaya->getCommunes()->findFirst(static fn (int $key, AlgerianCommune $commune): bool => \in_array($commune->getNameFr(), [$communeFr, $value('commune_name_fr')], true));
            if (null === $commune) {
                $commune = (new AlgerianCommune())
                    ->setNameFr($communeFr)
                    ->setNameEn($communeFr)
                    ->setNameAr($value('commune_name_ar'));
                $wilaya->addCommune($commune);
                $daira->addCommune($commune);
                $this->entityManager->persist($commune);
                ++$createdCommunes;
                $createdNames[] = \sprintf('commune %s (%s)', $communeFr, $code);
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

        if ($dryRun) {
            // A name that was corrected in the back office is not the name of the file: the import would create a duplicate.
            if ([] !== $createdNames) {
                $io->listing(\array_slice($createdNames, 0, 50));
            }
            $io->warning(\sprintf('Nothing is saved: this is a test. The import would create %d daïras and %d communes.', $createdDairas, $createdCommunes));

            return 0;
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
     * The slugs are compared, because the accents can differ: "Setif" in the wilaya "Sétif".
     */
    private function findChefLieu(AlgerianWilaya $wilaya): ?AlgerianCommune
    {
        $code = (string) $wilaya->getCode();
        $slug = $this->slug(Division2026::WILAYAS[(int) $code]['chefLieu'] ?? self::CHEFS_LIEUX[$code] ?? (string) $wilaya->getNameFr());

        return $wilaya->getCommunes()->findFirst(fn (int $key, AlgerianCommune $commune): bool => $this->slug((string) $commune->getNameFr()) === $slug);
    }

    private function slug(string $name): string
    {
        return $this->slugger->slug($name)->lower()->toString();
    }
}
