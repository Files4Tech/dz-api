<?php

namespace App\Service\Tools;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The GeoJSON file of the wilaya boundaries, offered on the Tools page.
 *
 * app:tools:import-wilaya-map creates the file from a source file, with a
 * metadata file next to it: source, license, number of wilayas, date.
 */
final readonly class WilayaMap
{
    public const FILENAME = 'algeria-wilayas.geojson';
    private const METADATA_FILENAME = 'algeria-wilayas.json';

    public function __construct(
        #[Autowire('%app.tools_dir%')]
        private string $directory,
        private Filesystem $filesystem,
    ) {
    }

    public function getPath(): string
    {
        return $this->directory.'/'.self::FILENAME;
    }

    public function exists(): bool
    {
        return is_file($this->getPath()) && is_file($this->getMetadataPath());
    }

    /**
     * @return array{source: string, license: string, count: int, generatedAt: string, size: int}|null
     */
    public function getMetadata(): ?array
    {
        if (!$this->exists()) {
            return null;
        }

        $metadata = json_decode((string) file_get_contents($this->getMetadataPath()), true, flags: \JSON_THROW_ON_ERROR);
        $metadata['size'] = (int) filesize($this->getPath());

        return $metadata;
    }

    /**
     * @param array<string, mixed> $featureCollection
     */
    public function save(array $featureCollection, string $source, string $license, \DateTimeImmutable $generatedAt): void
    {
        $this->filesystem->dumpFile($this->getPath(), json_encode($featureCollection, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES));
        $this->filesystem->dumpFile($this->getMetadataPath(), json_encode([
            'source' => $source,
            'license' => $license,
            'count' => \count($featureCollection['features'] ?? []),
            'generatedAt' => $generatedAt->format(\DATE_ATOM),
        ], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_PRETTY_PRINT));
    }

    private function getMetadataPath(): string
    {
        return $this->directory.'/'.self::METADATA_FILENAME;
    }
}
