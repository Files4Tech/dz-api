<?php

namespace App\Command\Calendar;

use App\Entity\Calendar\AlgerianSchoolHoliday;
use App\Enum\Calendar\SchoolHolidayType;
use App\Repository\Calendar\AlgerianSchoolHolidayRepository;
use App\Service\Calendar\AlgerianSchoolHolidays;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:calendar:sync-school-holidays', 'Creates the school holidays of App\Service\Calendar\AlgerianSchoolHolidays that are missing in the database')]
final readonly class SyncSchoolHolidaysCommand
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AlgerianSchoolHolidayRepository $repository,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $created = 0;
        foreach (AlgerianSchoolHolidays::YEARS as $schoolYear => $holidays) {
            foreach ($holidays as $code => [$lastSchoolDay, $backToSchoolDay]) {
                $type = SchoolHolidayType::from($code);
                // An existing period is not changed: the administrators correct it when the ministry moves a date.
                if (null !== $this->repository->findOneBy(['schoolYear' => $schoolYear, 'type' => $type])) {
                    continue;
                }

                $this->entityManager->persist((new AlgerianSchoolHoliday())
                    ->setSchoolYear($schoolYear)
                    ->setType($type)
                    ->setLastSchoolDay(new \DateTimeImmutable($lastSchoolDay))
                    ->setBackToSchoolDay(new \DateTimeImmutable($backToSchoolDay)));
                ++$created;
            }
        }
        $this->entityManager->flush();

        $io->success(\sprintf('%d periods of school holidays created.', $created));

        return 0;
    }
}
