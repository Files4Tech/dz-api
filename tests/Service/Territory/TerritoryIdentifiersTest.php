<?php

namespace App\Tests\Service\Territory;

use App\Entity\Territory\AlgerianCommune;
use App\Entity\Territory\AlgerianDaira;
use App\Entity\Territory\AlgerianWilaya;
use App\Service\Territory\TerritoryIdentifiers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class TerritoryIdentifiersTest extends KernelTestCase
{
    use ResetDatabase;

    public function testCodesFollowTheFrenchNamesAndExistingCodesStay(): void
    {
        $constantine = $this->wilaya('25', 'Constantine');
        $existing = $this->daira($constantine, 'Zighoud Youcef')->setCode('2501')->setSlug('zighoud-youcef');
        $this->save($constantine, $existing);

        $khroub = $this->daira($constantine, 'El Khroub');
        $ainAbid = $this->daira($constantine, 'Aïn Abid');
        static::getContainer()->get(TerritoryIdentifiers::class)->complete([$khroub, $existing, $ainAbid]);

        $this->assertSame('2501', $existing->getCode());
        $this->assertSame('2502', $ainAbid->getCode());
        $this->assertSame('2503', $khroub->getCode());
        $this->assertSame('ain-abid', $ainAbid->getSlug());
        $this->assertSame('el-khroub', $khroub->getSlug());
    }

    public function testTwoUnitsWithTheSameNameHaveDifferentSlugs(): void
    {
        $bejaia = $this->wilaya('06', 'Béjaïa');
        $tiziOuzou = $this->wilaya('15', 'Tizi Ouzou');
        $first = $this->daira($bejaia, 'Ouaguenoun');
        $second = $this->daira($tiziOuzou, 'Ouaguenoun');

        static::getContainer()->get(TerritoryIdentifiers::class)->complete([$second, $first]);

        $this->assertSame('ouaguenoun', $first->getSlug());
        $this->assertSame('ouaguenoun-15', $second->getSlug());
        $this->assertSame('0601', $first->getCode());
        $this->assertSame('1501', $second->getCode());
    }

    public function testDairasAndCommunesHaveTheirOwnCodesAndSlugs(): void
    {
        $oran = $this->wilaya('31', 'Oran');
        $daira = $this->daira($oran, 'Oran');
        $commune = (new AlgerianCommune())->setNameFr('Oran')->setNameEn('Oran')->setNameAr('وهران');
        $daira->addCommune($commune);

        static::getContainer()->get(TerritoryIdentifiers::class)->complete([$daira, $commune]);

        // The daïra 3101 and the commune 3101 are different things, in different APIs.
        $this->assertSame('3101', $daira->getCode());
        $this->assertSame('3101', $commune->getCode());
        $this->assertSame('oran', $daira->getSlug());
        $this->assertSame('oran', $commune->getSlug());
    }

    private function wilaya(string $code, string $name): AlgerianWilaya
    {
        return (new AlgerianWilaya())->setCode($code)->setNameFr($name)->setNameEn($name)->setNameAr($name);
    }

    private function daira(AlgerianWilaya $wilaya, string $name): AlgerianDaira
    {
        $daira = (new AlgerianDaira())->setNameFr($name)->setNameEn($name)->setNameAr($name);
        $wilaya->addDaira($daira);

        return $daira;
    }

    private function save(object ...$entities): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        foreach ($entities as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
    }
}
