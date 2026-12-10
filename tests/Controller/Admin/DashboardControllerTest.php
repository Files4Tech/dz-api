<?php

namespace App\Tests\Controller\Admin;

use App\Factory\Account\UserFactory;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Service\Api\ApiServices;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DashboardControllerTest extends WebTestCase
{
    use ResetDatabase;

    public function testDashboardShowsTheStatisticsAndTheLatestUsers(): void
    {
        $client = static::createClient();
        $admin = UserFactory::new()->admin()->create(['firstName' => 'Nadia']);
        UserFactory::createOne(['email' => 'nouveau@example.com']);
        $client->loginUser($admin);

        $client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.dz-hero h1', 'Bonjour Nadia');
        $this->assertSelectorTextContains('.dz-stats', '2');
        $this->assertSelectorTextContains('.dz-users', 'nouveau@example.com');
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

    public function testBackOfficeKeepsTheChosenLanguage(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create(['firstName' => 'Nadia']));

        $client->request('GET', '/admin?_locale=ar');
        $this->assertSelectorTextContains('.dz-hero h1', 'مرحبًا Nadia');

        $client->request('GET', '/admin');
        $this->assertSelectorTextContains('.dz-hero h1', 'مرحبًا Nadia');
        $this->assertSelectorExists('html[dir="rtl"]');

        $client->request('GET', '/admin?_locale=en');
        $this->assertSelectorTextContains('.dz-hero h1', 'Hello Nadia');
    }
}
