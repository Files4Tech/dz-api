<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Analytics\PageVisit;
use App\Factory\Account\UserFactory;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DashboardControllerTest extends WebTestCase
{
    use ResetDatabase;

    public function testDashboardShowsTheStatisticsAndTheLatestUsers(): void
    {
        $client = static::createClient();
        $admin = UserFactory::new()->admin()->create(['firstName' => 'Mohammed']);
        UserFactory::createOne(['email' => 'nouveau@example.com']);
        $client->loginUser($admin);

        $client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.dz-hero h1', 'Bonjour Mohammed');
        $this->assertSelectorTextContains('.dz-hero .dz-live-counters', '0 visite');
        $this->assertSelectorTextContains('.dz-hero .dz-live-counters', '0 en ligne');
        $this->assertSelectorTextContains('.dz-stats', '2');
        $this->assertSelectorTextContains('.dz-users', 'nouveau@example.com');
    }

    public function testDashboardShowsTheMostVisitedPagesInADonut(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        // 7 pages: the 5 most visited ones have a slice, the 2 others share one.
        foreach (['/contact' => 8, '/docs' => 7, '/' => 6, '/tools' => 5, '/status' => 4, '/privacy' => 1, '/legal-notice' => 1] as $page => $count) {
            for ($i = 0; $i < $count; ++$i) {
                $visit = new PageVisit((0 === $i % 2 ? '/fr' : '/ar').$page, '203.0.113.7', new \DateTimeImmutable('-1 day'));
                $entityManager->persist($visit->setGlobalPage($page));
            }
        }
        $entityManager->flush();

        $crawler = $client->request('GET', '/admin');

        $this->assertSelectorCount(6, '.dz-top-pages .dz-slice');
        $this->assertSelectorTextContains('.dz-top-pages .dz-donut-total', '32');
        $this->assertSelectorTextContains('.dz-top-pages .dz-legend li', '/contact');
        $this->assertStringContainsString('Autres', $crawler->filter('.dz-top-pages .dz-legend li')->last()->text());
    }

    public function testTheEmailAddressOfTheNavbarOpensTheAccountPage(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create(['email' => 'admin@example.com']));

        $crawler = $client->request('GET', '/admin');

        $link = $crawler->filter('.navbar-custom-menu .dz-user-account');
        $this->assertSame('admin@example.com', $link->text());
        $client->click($link->link());
        $this->assertResponseIsSuccessful();
        $this->assertRouteSame('app_account');
    }

    public function testTheNavbarHasALogoutButton(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());

        $crawler = $client->request('GET', '/admin');
        $client->click($crawler->filter('.navbar-custom-menu .dz-logout')->link());

        $this->assertResponseRedirects();
        $client->request('GET', '/admin');
        $this->assertResponseRedirects();
    }

    public function testAdministratorCanOpenTheUserList(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());

        $client->request('GET', '/admin');
        $client->clickLink('Gérer les utilisateurs');

        $this->assertResponseIsSuccessful();
    }

    public function testAdministratorCanOpenTheHolidayPages(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());

        $client->request('GET', '/admin');
        $client->clickLink('Jours fériés');
        $this->assertResponseIsSuccessful();

        $client->request('GET', static::getContainer()->get('router')->generate('admin_algerian_holiday_new'));
        $this->assertResponseIsSuccessful();
    }

    public function testAdministratorCanOpenTheTerritoryPages(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());

        foreach (['Wilayas', 'Daïras', 'Communes'] as $menuItem) {
            $client->request('GET', '/admin');
            $client->clickLink($menuItem);

            $this->assertResponseIsSuccessful();
        }
    }

    public function testAdministratorCanOpenTheApiPages(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());
        ApiTokenFactory::createOne(['service' => ApiServiceFactory::createDefaults()[ApiServices::HOLIDAYS]]);

        foreach (['Services API', 'Tokens API'] as $menuItem) {
            $client->request('GET', '/admin');
            $client->clickLink($menuItem);

            $this->assertResponseIsSuccessful();
        }
    }

    public function testTheMenuOpensTheTokensOfTheAdministrator(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());

        $crawler = $client->request('GET', '/admin');
        $link = $crawler->selectLink('Mes tokens')->link();
        $this->assertStringEndsWith('#tokens', $link->getUri());

        $client->click($link);
        $this->assertResponseIsSuccessful();
        $this->assertRouteSame('app_account');
        $this->assertSelectorExists('#tokens');
    }

    public function testBackOfficeKeepsTheChosenLanguage(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create(['firstName' => 'Mohammed']));

        $client->request('GET', '/admin?_locale=ar');
        $this->assertSelectorTextContains('.dz-hero h1', 'مرحبًا Mohammed');

        $client->request('GET', '/admin');
        $this->assertSelectorTextContains('.dz-hero h1', 'مرحبًا Mohammed');
        $this->assertSelectorExists('html[dir="rtl"]');

        $client->request('GET', '/admin?_locale=en');
        $this->assertSelectorTextContains('.dz-hero h1', 'Hello Mohammed');
    }
}
