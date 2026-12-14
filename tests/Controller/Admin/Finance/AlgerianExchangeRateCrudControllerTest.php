<?php

namespace App\Tests\Controller\Admin\Finance;

use App\Entity\Finance\AlgerianExchangeRate;
use App\Factory\Account\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class AlgerianExchangeRateCrudControllerTest extends WebTestCase
{
    use ResetDatabase;

    public function testAdministratorSeesTheRatesWithoutChangingThem(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist(new AlgerianExchangeRate(new \DateTimeImmutable('2026-12-13'), 'EUR', 1, '150.2002'));
        $entityManager->flush();

        $client->request('GET', '/admin');
        $client->clickLink('Taux de change');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('table', 'EUR');
        $this->assertSelectorNotExists('.action-new, .action-edit, .action-delete');
    }
}
