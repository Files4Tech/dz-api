<?php

namespace App\Tests\Controller\Admin\Calendar;

use App\Entity\Calendar\AlgerianSchoolHoliday;
use App\Enum\Calendar\SchoolHolidayType;
use App\Factory\Account\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class AlgerianSchoolHolidayCrudControllerTest extends WebTestCase
{
    use ResetDatabase;

    public function testAdministratorSeesTheHolidaysAndTheForm(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist((new AlgerianSchoolHoliday())
            ->setSchoolYear('2026-2027')
            ->setType(SchoolHolidayType::Winter)
            ->setLastSchoolDay(new \DateTimeImmutable('2026-12-17'))
            ->setBackToSchoolDay(new \DateTimeImmutable('2027-01-03')));
        $entityManager->flush();

        $client->request('GET', '/admin');
        $client->clickLink('Vacances scolaires');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('table', "Vacances d'hiver");
        $this->assertSelectorTextContains('table', 'jeudi 17 décembre 2026');

        $client->click($client->getCrawler()->filter('.action-new')->link());
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('select[name$="[type]"] option:contains("Vacances de printemps")');
    }
}
