<?php

namespace App\Tests\Command\Calendar;

use App\Entity\Calendar\AlgerianHoliday;
use App\Repository\Calendar\AlgerianHolidayRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Test\ResetDatabase;

final class SyncHolidaysCommandTest extends KernelTestCase
{
    use ResetDatabase;

    public function testCommandCreatesTheNationalHolidaysOnlyOnce(): void
    {
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:calendar:sync-holidays'));

        $command->execute(['from' => '2024', 'to' => '2025']);
        $command->assertCommandIsSuccessful();
        $command->execute(['from' => '2024', 'to' => '2025']);
        $command->assertCommandIsSuccessful();

        $repository = static::getContainer()->get(AlgerianHolidayRepository::class);
        // 5 national holidays at a fixed date, for 2 years. Religious holidays are entered by hand.
        $this->assertSame(10, $repository->count());
        $this->assertSame(['2024-07-05', '2025-07-05'], array_map(
            static fn (AlgerianHoliday $holiday): string => $holiday->getDate()->format('Y-m-d'),
            $repository->findBy(['code' => 'independence_day'], ['date' => 'ASC']),
        ));
    }
}
