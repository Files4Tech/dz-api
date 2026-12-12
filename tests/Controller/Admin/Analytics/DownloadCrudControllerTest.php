<?php

namespace App\Tests\Controller\Admin\Analytics;

use App\Entity\Analytics\PageVisit;
use App\Factory\Account\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DownloadCrudControllerTest extends WebTestCase
{
    use ResetDatabase;

    public function testDownloadsAndVisitsHaveTheirOwnList(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist((new PageVisit('/fr/contact', '10.0.0.1', new \DateTimeImmutable()))->setGlobalPage('/contact'));
        $entityManager->persist((new PageVisit('/fr/tools/svg-maps/algeria-wilayas.svg', '10.0.0.1', new \DateTimeImmutable()))
            ->setGlobalPage('/tools/svg-maps/algeria-wilayas.svg')
            ->setDownload(true));
        $entityManager->flush();
        $client->loginUser(UserFactory::new()->admin()->create());

        $client->request('GET', '/admin');
        $client->clickLink('Téléchargements');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('table.datagrid', '/tools/svg-maps/algeria-wilayas.svg');
        $this->assertSelectorTextNotContains('table.datagrid', '/contact');

        $client->request('GET', '/admin');
        $client->clickLink('Visites');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('table.datagrid', '/contact');
        $this->assertSelectorTextNotContains('table.datagrid', 'algeria-wilayas.svg');
    }
}
