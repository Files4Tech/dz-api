<?php

namespace App\Factory\Docs;

use App\Entity\Docs\ChangelogVersion;
use App\Service\Docs\ChangelogHistory;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<ChangelogVersion>
 */
final class ChangelogVersionFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return ChangelogVersion::class;
    }

    /**
     * The versions of App\Service\Docs\ChangelogHistory, as app:docs:sync-changelog creates them.
     *
     * @return list<ChangelogVersion>
     */
    public static function createHistory(): array
    {
        $versions = [];
        foreach (ChangelogHistory::VERSIONS as $version => $data) {
            $versions[] = self::createOne([
                'version' => $version,
                'releasedAt' => new \DateTimeImmutable($data['date']),
                'changesFr' => implode("\n", $data['fr']),
                'changesEn' => implode("\n", $data['en']),
                'changesAr' => implode("\n", $data['ar']),
            ]);
        }

        return $versions;
    }

    protected function defaults(): array
    {
        return [
            'version' => \sprintf('%d.%d.%d', self::faker()->unique()->numberBetween(2, 99), self::faker()->numberBetween(0, 9), 0),
            'releasedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeThisYear()),
            'changesFr' => self::faker()->sentence(),
            'changesEn' => self::faker()->sentence(),
            'changesAr' => self::faker()->sentence(),
        ];
    }
}
