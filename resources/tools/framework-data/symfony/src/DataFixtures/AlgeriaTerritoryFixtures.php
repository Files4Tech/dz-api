<?php

namespace App\DataFixtures;

use App\Entity\Commune;
use App\Entity\Daira;
use App\Entity\Wilaya;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Load it with: php bin/console doctrine:fixtures:load --group=algeria --append
 * Without --append, the command first deletes all the data of the database.
 */
final class AlgeriaTerritoryFixtures extends Fixture implements FixtureGroupInterface
{
    public static function getGroups(): array
    {
        return ['algeria'];
    }

    public function load(ObjectManager $manager): void
    {
        $wilayas = [];
        foreach ($this->read('wilayas') as $row) {
            $manager->persist($wilayas[$row['code']] = new Wilaya($row['code'], $row['name_fr'], $row['name_en'], $row['name_ar']));
        }

        $dairas = [];
        foreach ($this->read('dairas') as $row) {
            $manager->persist($dairas[$row['id']] = new Daira($row['id'], $wilayas[$row['wilaya_code']], $row['name_fr'], $row['name_en'], $row['name_ar']));
        }

        foreach ($this->read('communes') as $row) {
            $manager->persist(new Commune($row['id'], $wilayas[$row['wilaya_code']], $dairas[$row['daira_id']], $row['name_fr'], $row['name_en'], $row['name_ar']));
        }

        $manager->flush();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function read(string $name): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/data/algeria-'.$name.'.json'), true, flags: \JSON_THROW_ON_ERROR);
    }
}
