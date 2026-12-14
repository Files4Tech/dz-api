<?php

namespace App\Tests\Api\Calendar;

use App\Entity\Calendar\AlgerianSchoolHoliday;
use App\Enum\Calendar\SchoolHolidayType;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Zenstruck\Foundry\Test\ResetDatabase;

final class AlgerianSchoolHolidayApiTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $services = ApiServiceFactory::createDefaults();
        ApiTokenFactory::createOne(['service' => $services[ApiServices::SCHOOL_HOLIDAYS], 'plainToken' => 'dzapi_school']);
        ApiTokenFactory::createOne(['service' => $services[ApiServices::HOLIDAYS], 'plainToken' => 'dzapi_holidays']);
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_school');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        foreach ([
            ['2025-2026', SchoolHolidayType::Winter, '2025-12-18', '2026-01-04'],
            ['2026-2027', SchoolHolidayType::Spring, '2027-03-18', '2027-04-04'],
            ['2026-2027', SchoolHolidayType::Winter, '2026-12-17', '2027-01-03'],
        ] as [$schoolYear, $type, $lastSchoolDay, $backToSchoolDay]) {
            $entityManager->persist((new AlgerianSchoolHoliday())
                ->setSchoolYear($schoolYear)
                ->setType($type)
                ->setLastSchoolDay(new \DateTimeImmutable($lastSchoolDay))
                ->setBackToSchoolDay(new \DateTimeImmutable($backToSchoolDay)));
        }
        $entityManager->flush();
    }

    public function testHolidaysOfASchoolYear(): void
    {
        $holidays = $this->getJson('/api/v1/school-holidays/2026-2027');

        $this->assertSame(['winter', 'spring'], array_column($holidays, 'code'));
        $this->assertEquals([
            'schoolYear' => '2026-2027',
            'code' => 'winter',
            'name' => ['fr' => "Vacances d'hiver", 'en' => 'Winter holidays', 'ar' => 'عطلة الشتاء'],
            'lastSchoolDay' => '2026-12-17',
            'startDate' => '2026-12-18',
            'endDate' => '2027-01-02',
            'backToSchoolDay' => '2027-01-03',
        ], $holidays[0]);
        $this->assertSame([], $this->getJson('/api/v1/school-holidays/2030-2031'));
    }

    #[TestWith(['2026-08-31', '2025-2026'])]
    #[TestWith(['2026-09-01', '2026-2027'])]
    #[TestWith(['2027-01-15', '2026-2027'])]
    public function testCurrentSchoolYear(string $today, string $schoolYear): void
    {
        static::mockTime($today.' 12:00:00');

        $this->assertSame([$schoolYear], array_values(array_unique(array_column($this->getJson('/api/v1/school-holidays'), 'schoolYear'))));
    }

    public function testInvalidSchoolYearIsNotFound(): void
    {
        $this->client->request('GET', '/api/v1/school-holidays/2026');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testTokenOfAnotherServiceIsRefused(): void
    {
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_holidays');

        $this->client->request('GET', '/api/v1/school-holidays');

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @return array<mixed>
     */
    private function getJson(string $url): array
    {
        $this->client->request('GET', $url);

        $this->assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
