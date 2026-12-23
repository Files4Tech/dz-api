<?php

namespace App\Service\Territory;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Gives a code and a slug to the daïras and the communes that have none. The source
 * data has no codes: the code is the code of the wilaya, then the number of the daïra
 * or of the commune in the wilaya, in the order of the French names. A code or a slug
 * never changes once given, because the users of the API keep them.
 */
final readonly class TerritoryIdentifiers
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SluggerInterface $slugger,
    ) {
    }

    /**
     * @param iterable<TerritoryUnit> $units daïras or communes; they must have a wilaya
     */
    public function complete(iterable $units): void
    {
        /** @var array<class-string<TerritoryUnit>, list<TerritoryUnit>> $missing */
        $missing = [];
        foreach ($units as $unit) {
            if (null === $unit->getCode() || null === $unit->getSlug()) {
                $missing[$unit::class][] = $unit;
            }
        }

        // The daïras and the communes have their own codes and slugs.
        foreach ($missing as $class => $classUnits) {
            $this->completeClass($class, $classUnits);
        }
    }

    /**
     * @param class-string<TerritoryUnit> $class
     * @param list<TerritoryUnit>         $units
     */
    private function completeClass(string $class, array $units): void
    {
        usort($units, static fn (TerritoryUnit $a, TerritoryUnit $b): int => [$a->getWilaya()?->getCode(), $a->getNameFr()] <=> [$b->getWilaya()?->getCode(), $b->getNameFr()]);
        $codes = array_flip($this->existing($class, 'code'));
        $slugs = array_flip($this->existing($class, 'slug'));

        foreach ($units as $unit) {
            $wilayaCode = (string) $unit->getWilaya()?->getCode();

            if (null === $unit->getCode()) {
                $number = 1;
                while (isset($codes[$code = \sprintf('%s%02d', $wilayaCode, $number)])) {
                    ++$number;
                }
                $unit->setCode($code);
                $codes[$code] = true;
            }

            if (null === $unit->getSlug()) {
                $base = $this->slugger->slug((string) $unit->getNameFr())->lower()->toString();
                // Two daïras or two communes of different wilayas can have the same name.
                $slug = isset($slugs[$base]) ? $base.'-'.$wilayaCode : $base;
                for ($number = 2; isset($slugs[$slug]); ++$number) {
                    $slug = $base.'-'.$wilayaCode.'-'.$number;
                }
                $unit->setSlug($slug);
                $slugs[$slug] = true;
            }
        }
    }

    /**
     * @param class-string<TerritoryUnit> $class
     *
     * @return list<string>
     */
    private function existing(string $class, string $field): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select(\sprintf('e.%s', $field))
            ->from($class, 'e')
            ->where(\sprintf('e.%s IS NOT NULL', $field))
            ->getQuery()
            ->getSingleColumnResult();
    }
}
