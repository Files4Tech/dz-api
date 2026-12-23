<?php

namespace App\Tests\Controller\Admin\Analytics;

use App\Entity\Analytics\PageVisit;
use App\Enum\Analytics\VisitorType;
use App\Factory\Account\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DownloadCrudControllerTest extends WebTestCase
{
    use ResetDatabase;

    public function testVisitsCanBeFilteredByTypeOfVisitor(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist(new PageVisit('/fr/contact', '10.0.0.1', new \DateTimeImmutable()));
        $entityManager->persist((new PageVisit('/fr/docs', '10.0.0.2', new \DateTimeImmutable()))->setVisitorType(VisitorType::SearchEngine)->setBotName('Googlebot'));
        $entityManager->flush();
        $client->loginUser(UserFactory::new()->admin()->create());

        $client->request('GET', '/admin/page-visit?filters[visitorType][comparison]==&filters[visitorType][value]=search_engine');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(1, 'table.datagrid tbody tr[data-id]');
        $this->assertSelectorTextContains('table.datagrid tbody', 'Moteur de recherche');
        $this->assertSelectorTextContains('table.datagrid tbody', 'Googlebot');
    }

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
