<?php

namespace App\Tests\Entity;

use App\Entity\Calendar\AlgerianHoliday;
use App\Enum\Calendar\HolidayType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class BaseEntityTest extends KernelTestCase
{
    use ResetDatabase;

    public function testCreationAndUpdateDatesAreFilledIn(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $holiday = (new AlgerianHoliday())
            ->setCode('labour_day')
            ->setNameFr('Fête du Travail')
            ->setNameEn('Labour Day')
            ->setNameAr('عيد العمال')
            ->setType(HolidayType::National)
            ->setDate(new \DateTimeImmutable('2027-05-01'));
        $entityManager->persist($holiday);
        $entityManager->flush();

        $this->assertNotNull($holiday->getCreatedAt());
        $this->assertNull($holiday->getUpdatedAt());

        $holiday->setNameEn('Labor Day');
        $entityManager->flush();

        $this->assertNotNull($holiday->getUpdatedAt());
        $this->assertGreaterThanOrEqual($holiday->getCreatedAt(), $holiday->getUpdatedAt());
    }
}
