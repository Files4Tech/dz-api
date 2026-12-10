<?php

namespace App\Command\Calendar;

use App\Entity\Calendar\AlgerianHoliday;
use App\Repository\Calendar\AlgerianHolidayRepository;
use App\Service\Calendar\AlgerianHolidays;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:calendar:sync-holidays',
    description: 'Creates or updates the national holidays of Algeria, which have a fixed date, for a range of years.',
)]
final class SyncHolidaysCommand
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AlgerianHolidayRepository $holidayRepository,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('First year, for example 2024')] int $from,
        #[Argument('Last year, for example 2027')] int $to,
    ): int {
        if ($from > $to) {
            $io->error('The first year must be before the last year.');

            return 1;
        }

        $created = 0;
        foreach (AlgerianHolidays::definitions() as $definition) {
            if (!isset($definition['month'], $definition['day'])) {
                continue;
            }

            for ($year = $from; $year <= $to; ++$year) {
                $date = new \DateTimeImmutable(\sprintf('%04d-%02d-%02d', $year, $definition['month'], $definition['day']));
                $holiday = $this->holidayRepository->findOneBy(['code' => $definition['code'], 'date' => $date]);
                if (null === $holiday) {
                    $holiday = (new AlgerianHoliday())->setCode($definition['code'])->setDate($date);
                    $this->entityManager->persist($holiday);
                    ++$created;
                }
                $holiday
                    ->setNameFr($definition['fr'])
                    ->setNameEn($definition['en'])
                    ->setNameAr($definition['ar'])
                    ->setType($definition['type']);
            }
        }

        $this->entityManager->flush();

        $io->success(\sprintf('National holidays from %d to %d are up to date: %d created.', $from, $to, $created));
        $io->note('Enter the religious and exceptional holidays in the back office, in Calendrier > Jours fériés.');

        return 0;
    }
}
