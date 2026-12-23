<?php

namespace App\Tests\Controller;

use App\Entity\Calendar\AlgerianHoliday;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Zenstruck\Foundry\Test\ResetDatabase;

final class HolidaysCalendarTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        self::mockTime('2026-12-13 12:00');
        $this->client = static::createClient();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($this->createHoliday('independence_day', "Fête de l'Indépendance", '2026-07-05'));
        $entityManager->persist($this->createHoliday('eid_al_adha', 'Aïd el-Adha', '2027-05-16'));
        $entityManager->persist($this->createHoliday('eid_al_adha', 'Aïd el-Adha', '2027-05-17', 2));
        $entityManager->flush();
    }

    public function testCalendarShowsTheCurrentYearByDefault(): void
    {
        $this->client->request('GET', '/fr/tools');
        $crawler = $this->client->click($this->client->getCrawler()->filter('a[href="/fr/tools/holidays-calendar"]')->link());

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Jours fériés 2026 en Algérie');
        $this->assertSelectorExists('.tool-api a[href="/fr/docs/holidays"]');
        $this->assertCount(12, $crawler->filter('.calendar-month'));
        $this->assertCount(365, $crawler->filter('.calendar-month td span'));
        $this->assertSelectorTextSame('.is-today', '13');
        $this->assertSame(['2026', '2027'], $crawler->filter('.calendar-years a')->each(static fn ($link): string => $link->text()));
    }

    public function testHolidaysOfAYearAreOnTheirDays(): void
    {
        $crawler = $this->client->request('GET', '/ar/tools/holidays-calendar/2027');

        $this->assertResponseIsSuccessful();
        $may = $crawler->filter('.calendar-month')->eq(4);
        $this->assertSame(['16', '17'], $may->filter('td.is-holiday')->each(static fn ($day): string => $day->text()));
        $this->assertCount(2, $crawler->filter('td.is-holiday'));
        // 16 May 2027 is a Sunday: the first column.
        $this->assertSame('16', $may->filter('tbody tr')->eq(3)->filter('td')->first()->text());
        $this->assertStringContainsString('Aïd el-Adha (ar) (اليوم 2)', $may->filter('.calendar-holidays')->text());
        $this->assertSelectorNotExists('.is-today');
    }

    public function testYearWithoutHolidaysIsNotFound(): void
    {
        $this->client->request('GET', '/fr/tools/holidays-calendar/1990');

        $this->assertResponseStatusCodeSame(404);
    }

    private function createHoliday(string $code, string $name, string $date, int $dayNumber = 1): AlgerianHoliday
    {
        return (new AlgerianHoliday())
            ->setCode($code)
            ->setNameFr($name)
            ->setNameEn($name.' (en)')
            ->setNameAr($name.' (ar)')
            ->setDate(new \DateTimeImmutable($date))
            ->setDayNumber($dayNumber);
    }
}
