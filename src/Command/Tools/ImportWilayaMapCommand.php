<?php

namespace App\Command\Tools;

use App\Entity\Territory\AlgerianWilaya;
use App\Repository\Territory\AlgerianWilayaRepository;
use App\Service\Tools\WilayaMap;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Creates the GeoJSON file of the Tools page from a GeoJSON file of the wilaya boundaries,
 * such as an export of OpenStreetMap.
 *
 * Each feature of the source is matched to a wilaya of the database by its code: a property
 * such as "ref" ("16") or "ISO3166-2" ("DZ-16"). The output keeps the geometry, with
 * coordinates rounded to 5 decimals (about 1 metre), and replaces the properties with the
 * code and the names of the wilaya in French, English and Arabic.
 */
#[AsCommand(
    name: 'app:tools:import-wilaya-map',
    description: 'Creates the GeoJSON map of the wilayas, offered on the Tools page, from a GeoJSON file of their boundaries.',
)]
final class ImportWilayaMapCommand
{
    /**
     * The properties that can hold the code of the wilaya, in the order they are read.
     */
    private const CODE_PROPERTIES = ['code', 'wilaya_code', 'ref', 'ISO3166-2', 'iso_3166_2', 'shapeISO'];

    private const PRECISION = 5;

    public function __construct(
        private readonly AlgerianWilayaRepository $wilayaRepository,
        private readonly WilayaMap $wilayaMap,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Path of a GeoJSON file (FeatureCollection) with one feature per wilaya')] string $file,
        #[Option('Name of the source, shown on the Tools page, for example "OpenStreetMap"')] string $source = '',
        #[Option('License of the source, shown on the Tools page, for example "ODbL 1.0"')] string $license = '',
        #[Option('Property of the features that holds the code of the wilaya, when it is not one of the usual ones')] string $codeProperty = '',
    ): int {
        if ('' === $source || '' === $license) {
            $io->error('Give the source and the license of the boundaries, for example: --source="© OpenStreetMap contributors" --license="ODbL 1.0".');

            return 1;
        }

        if (!is_file($file) || !is_readable($file)) {
            $io->error(\sprintf('The file "%s" cannot be read.', $file));

            return 1;
        }

        try {
            $collection = json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            $io->error(\sprintf('The file is not valid JSON: %s', $exception->getMessage()));

            return 1;
        }

        if (!\is_array($collection) || 'FeatureCollection' !== ($collection['type'] ?? null) || !\is_array($collection['features'] ?? null)) {
            $io->error('The file is not a GeoJSON FeatureCollection.');

            return 1;
        }

        $wilayas = [];
        foreach ($this->wilayaRepository->findAll() as $wilaya) {
            $wilayas[(string) $wilaya->getCode()] = $wilaya;
        }
        if ([] === $wilayas) {
            $io->error('There is no wilaya in the database. Run app:territory:import-communes first.');

            return 1;
        }

        $codeProperties = '' === $codeProperty ? self::CODE_PROPERTIES : [$codeProperty];
        $features = [];
        $skipped = [];
        foreach ($collection['features'] as $index => $feature) {
            $code = $this->findCode($feature['properties'] ?? [], $codeProperties);
            $geometry = $feature['geometry'] ?? null;
            if (null === $code || !isset($wilayas[$code]) || !\in_array($geometry['type'] ?? null, ['Polygon', 'MultiPolygon'], true)) {
                $skipped[] = \sprintf('#%d %s', $index, $this->describe($feature['properties'] ?? []));
                continue;
            }

            $features[$code] = $this->createFeature($wilayas[$code], $geometry);
        }
        ksort($features);

        $missing = array_diff(array_keys($wilayas), array_keys($features));
        if ([] === $features) {
            $io->error(\sprintf('No feature matches a wilaya. Give the property that holds the code with --code-property. Properties of the first feature: %s.', $this->describe($collection['features'][0]['properties'] ?? [])));

            return 1;
        }

        $this->wilayaMap->save(
            ['type' => 'FeatureCollection', 'features' => array_values($features)],
            $source,
            $license,
            $this->clock->now(),
        );

        $io->success(\sprintf('The map has %d wilayas: %s.', \count($features), $this->wilayaMap->getPath()));
        if ([] !== $skipped) {
            $io->warning(['Features skipped (no known wilaya code, or no polygon):', ...$skipped]);
        }
        if ([] !== $missing) {
            $io->warning(\sprintf('Wilayas without boundaries: %s.', implode(', ', $missing)));
        }

        return 0;
    }

    /**
     * Reads "16", "016", "DZ-16" or 16 as the code "16".
     *
     * @param array<string, mixed> $properties
     * @param list<string>         $codeProperties
     */
    private function findCode(array $properties, array $codeProperties): ?string
    {
        foreach ($codeProperties as $property) {
            $value = $properties[$property] ?? null;
            if (!\is_string($value) && !\is_int($value)) {
                continue;
            }

            if (1 === preg_match('/(\d+)$/', (string) $value, $matches)) {
                $code = ltrim($matches[1], '0');
                if ('' !== $code && \strlen($code) <= 2) {
                    return str_pad($code, 2, '0', \STR_PAD_LEFT);
                }
            }
        }

        return null;
    }

    /**
     * @param array{type: string, coordinates: array<mixed>} $geometry
     *
     * @return array<string, mixed>
     */
    private function createFeature(AlgerianWilaya $wilaya, array $geometry): array
    {
        return [
            'type' => 'Feature',
            'id' => $wilaya->getCode(),
            'properties' => [
                'code' => $wilaya->getCode(),
                'name' => $wilaya->getNames(),
            ],
            'geometry' => [
                'type' => $geometry['type'],
                'coordinates' => $this->round($geometry['coordinates']),
            ],
        ];
    }

    /**
     * @param array<mixed> $coordinates
     *
     * @return array<mixed>
     */
    private function round(array $coordinates): array
    {
        return array_map(
            fn (mixed $value): mixed => \is_array($value) ? $this->round($value) : round((float) $value, self::PRECISION),
            $coordinates,
        );
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function describe(array $properties): string
    {
        $scalars = array_filter($properties, static fn (mixed $value): bool => \is_scalar($value));

        return (string) json_encode(\array_slice($scalars, 0, 6, true), \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
    }
}
