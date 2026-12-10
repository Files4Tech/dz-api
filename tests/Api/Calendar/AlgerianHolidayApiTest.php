<?php

namespace App\Tests\Api\Calendar;

use App\Entity\Calendar\AlgerianHoliday;
use App\Enum\Calendar\HolidayType;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Zenstruck\Foundry\Test\ResetDatabase;

final class AlgerianHolidayApiTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        ApiTokenFactory::createOne(['service' => ApiServiceFactory::createDefaults()[ApiServices::HOLIDAYS], 'plainToken' => 'dzapi_test']);
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_test');

        $this->createHoliday('independence_day', "Fête de l'Indépendance", HolidayType::National, '2027-07-05');
        $this->createHoliday('independence_day', "Fête de l'Indépendance", HolidayType::National, '2026-07-05');
        $this->createHoliday('eid_al_adha', 'Aïd el-Adha', HolidayType::Religious, '2027-05-17', 2);
        $this->createHoliday('eid_al_adha', 'Aïd el-Adha', HolidayType::Religious, '2027-05-16', 1);
        static::getContainer()->get(EntityManagerInterface::class)->flush();
    }

    public function testHolidaysOfAYearAreSortedByDate(): void
    {
        $holidays = $this->getHolidays('/api/v1/algerian-holidays/2027');

        $this->assertSame(['2027-05-16', '2027-05-17', '2027-07-05'], array_column($holidays, 'date'));
        // The order of the keys does not matter in JSON: assertEquals ignores it.
        $this->assertEquals([
            'date' => '2027-05-17',
            'code' => 'eid_al_adha',
            'name' => ['fr' => 'Aïd el-Adha', 'en' => 'Aïd el-Adha (en)', 'ar' => 'Aïd el-Adha (ar)'],
            'type' => 'religious',
            'day' => 2,
        ], $holidays[1]);
    }

    public function testHolidaysCanBeFilteredByType(): void
    {
        $holidays = $this->getHolidays('/api/v1/algerian-holidays/2027?type=national');

        $this->assertSame(['independence_day'], array_column($holidays, 'code'));
    }

    public function testYearDefaultsToTheCurrentYear(): void
    {
        self::mockTime('2026-03-01');

        $holidays = $this->getHolidays('/api/v1/algerian-holidays');

        $this->assertSame(['2026-07-05'], array_column($holidays, 'date'));
    }

    public function testInvalidParametersAreRejected(): void
    {
        $this->client->request('GET', '/api/v1/algerian-holidays/27');
        $this->assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/api/v1/algerian-holidays/2027?type=birthday');
        $this->assertResponseStatusCodeSame(400);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getHolidays(string $url): array
    {
        $this->client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    private function createHoliday(string $code, string $name, HolidayType $type, string $date, int $dayNumber = 1): void
    {
        static::getContainer()->get(EntityManagerInterface::class)->persist((new AlgerianHoliday())
            ->setCode($code)
            ->setNameFr($name)
            ->setNameEn($name.' (en)')
            ->setNameAr($name.' (ar)')
            ->setType($type)
            ->setDate(new \DateTimeImmutable($date))
            ->setDayNumber($dayNumber));
    }
}
