<?php

namespace App\Tests\Command\Calendar;

use App\Entity\Calendar\AlgerianSchoolHoliday;
use App\Enum\Calendar\SchoolHolidayType;
use App\Repository\Calendar\AlgerianSchoolHolidayRepository;
use App\Service\Calendar\AlgerianSchoolHolidays;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class SyncSchoolHolidaysCommandTest extends KernelTestCase
{
    use ResetDatabase;

    public function testCommandCreatesTheMissingHolidaysWithoutChangingTheOthers(): void
    {
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:calendar:sync-school-holidays'));
        $repository = static::getContainer()->get(AlgerianSchoolHolidayRepository::class);

        $command->execute([]);
        $command->assertCommandIsSuccessful();
        $this->assertCount(0, static::getContainer()->get(ValidatorInterface::class)->validate($repository->findAll()));
        $winter = $repository->findOneBy(['schoolYear' => '2026-2027', 'type' => SchoolHolidayType::Winter]);
        $this->assertInstanceOf(AlgerianSchoolHoliday::class, $winter);
        $this->assertSame('2026-12-17', $winter->getLastSchoolDay()?->format('Y-m-d'));

        $winter->setBackToSchoolDay(new \DateTimeImmutable('2027-01-10'));
        static::getContainer()->get(EntityManagerInterface::class)->flush();
        $command->execute([]);
        $command->assertCommandIsSuccessful();

        $this->assertSame('2027-01-10', $winter->getBackToSchoolDay()?->format('Y-m-d'));
        $this->assertSame(array_sum(array_map(\count(...), AlgerianSchoolHolidays::YEARS)), $repository->count());
    }
}
