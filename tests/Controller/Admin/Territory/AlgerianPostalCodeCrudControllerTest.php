<?php

namespace App\Tests\Controller\Admin\Territory;

use App\Entity\Territory\AlgerianPostalCode;
use App\Factory\Account\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class AlgerianPostalCodeCrudControllerTest extends WebTestCase
{
    use ResetDatabase;

    public function testAdministratorFindsAndOpensAPostalCode(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist((new AlgerianPostalCode())->setCode('03001')->setPlaces(['Aflou', 'Bouzertala']));
        $entityManager->persist((new AlgerianPostalCode())->setCode('16008')->setPlaces(['Bab El Oued']));
        $entityManager->flush();

        $client->request('GET', '/admin');
        $crawler = $client->clickLink('Codes postaux');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', '16008');

        $client->request('GET', $client->getRequest()->getUri().'?query=Bouzertala');
        $this->assertSelectorTextContains('table', '03001');
        $this->assertSelectorTextNotContains('table', '16008');

        $client->click($crawler->filter('a.action-edit')->first()->link());
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[value="Bouzertala"]');
    }
}
