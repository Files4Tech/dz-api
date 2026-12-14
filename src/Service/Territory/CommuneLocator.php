<?php

namespace App\Service\Territory;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Finds the commune of a GPS position, with the limits of resources/territory/communes-limits.tsv.
 *
 * Each line of the file has the box of the commune (west, south, east, north), its wilaya, its
 * slug, then its limits: a JSON list of rings, each one [longitude, latitude, longitude, ...].
 * The limits are decoded only when the position is in the box, so that a call stays fast
 * without a cache.
 */
final readonly class CommuneLocator
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/resources/territory/communes-limits.tsv')]
        private string $file,
    ) {
    }

    /**
     * @return array{wilaya: string, slug: string}|null null when the position is not in Algeria
     */
    public function locate(float $latitude, float $longitude): ?array
    {
        foreach ($this->read() as [$west, $south, $east, $north, $wilaya, $slug, $limits]) {
            if ($longitude >= (float) $west && $longitude <= (float) $east && $latitude >= (float) $south && $latitude <= (float) $north
                && $this->contains(json_decode($limits, true, flags: \JSON_THROW_ON_ERROR), $latitude, $longitude)) {
                return ['wilaya' => $wilaya, 'slug' => $slug];
            }
        }

        return null;
    }

    /**
     * @return iterable<array{wilaya: string, slug: string}> the communes of the file
     */
    public function communes(): iterable
    {
        foreach ($this->read() as [, , , , $wilaya, $slug]) {
            yield ['wilaya' => $wilaya, 'slug' => $slug];
        }
    }

    /**
     * @return iterable<array{string, string, string, string, string, string, string}>
     */
    private function read(): iterable
    {
        foreach (new \SplFileObject($this->file) as $line) {
            // The first lines give the source and the license of the limits.
            if ('' !== $line && '#' !== $line[0]) {
                yield explode("\t", $line, 7);
            }
        }
    }

    /**
     * Counts the sides of the rings on the east of the position: an odd number means that the
     * position is inside. This also works for the holes and for the communes in several parts.
     *
     * @param list<list<float>> $rings
     */
    private function contains(array $rings, float $latitude, float $longitude): bool
    {
        $inside = false;
        foreach ($rings as $ring) {
            $count = \count($ring);
            [$previousX, $previousY] = [$ring[$count - 2], $ring[$count - 1]];
            for ($i = 0; $i < $count; $i += 2) {
                [$x, $y] = [$ring[$i], $ring[$i + 1]];
                if (($y > $latitude) !== ($previousY > $latitude)
                    && $longitude < ($previousX - $x) * ($latitude - $y) / ($previousY - $y) + $x) {
                    $inside = !$inside;
                }
                [$previousX, $previousY] = [$x, $y];
            }
        }

        return $inside;
    }
}
