<?php

namespace App\Tests\Controller\Admin\Analytics;

use App\Entity\Analytics\PageVisit;
use App\Factory\Account\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\ResetDatabase;

final class VisitStatisticsControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        static::mockTime(new \DateTimeImmutable('2026-12-11 12:00'));
        $this->client = static::createClient();
    }

    public function testStatisticsCountTheVisitsOfThePeriod(): void
    {
        $this->addVisit('2026-12-11 09:00', '/fr', '41.0.0.1', 'Chrome', 'DZ');
        $this->addVisit('2026-12-11 09:30', '/fr/docs', '41.0.0.1', 'Chrome', 'DZ');
        $this->addVisit('2026-12-10 10:00', '/ar', '41.0.0.2', 'Firefox', 'FR');
        $this->addVisit('2026-12-10 11:00', '/fr/tools/svg-maps/algeria-wilayas.svg', '41.0.0.2', 'Firefox', 'FR', true);
        // Before the period of 7 days, inside the period of 30 days.
        $this->addVisit('2026-12-01 10:00', '/contact', '41.0.0.3', 'Safari', 'DZ');
        $this->client->loginUser(UserFactory::new()->admin()->create());

        $this->client->request('GET', '/admin/statistics?period=7');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['3', '2', '1,5', '1'], $this->getTexts('.dz-stat strong'));
        $this->assertSelectorCount(7, '.dz-chart-data tbody tr');
        $this->assertSelectorTextContains('.dz-chart-data tbody tr', '11/12/2026');
        $this->assertSame(['Chrome', 'Firefox'], $this->getTexts('.dz-donuts .dz-card:first-child .dz-legend span'));
        $this->assertSame(['/', '/docs'], $this->getTexts('.dz-halves .dz-card:nth-child(1) code'));
        $this->assertSame(['/ar', '/fr', '/fr/docs'], $this->getTexts('.dz-halves .dz-card:nth-child(2) code'));
        $this->assertSame(['Algérie', 'France'], $this->getTexts('.dz-halves .dz-card:nth-child(3) li > div > span'));
        $this->assertSame(['/tools/svg-maps/algeria-wilayas.svg'], $this->getTexts('.dz-halves .dz-card:nth-child(5) code'));
    }

    public function testPagesLinkToTheHistoryOfTheirVisits(): void
    {
        $this->addVisit('2026-12-11 09:00', '/fr/docs', '41.0.0.1', 'Chrome', 'DZ');
        $this->addVisit('2026-12-11 09:10', '/ar/docs', '41.0.0.1', 'Chrome', 'DZ');
        $this->addVisit('2026-12-11 09:20', '/fr/contact', '41.0.0.1', 'Chrome', 'DZ');
        $this->client->loginUser(UserFactory::new()->admin()->create());

        $this->client->request('GET', '/admin/statistics');
        $this->client->clickLink('/docs');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(2, 'table.datagrid tbody tr[data-id]');

        $this->client->request('GET', '/admin/statistics');
        $this->client->clickLink('/ar/docs');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(1, 'table.datagrid tbody tr[data-id]');
    }

    public function testPeriodCanBeChanged(): void
    {
        $this->addVisit('2026-12-01 10:00', '/contact', '41.0.0.3', 'Safari', 'DZ');
        $this->client->loginUser(UserFactory::new()->admin()->create());

        // An unknown period falls back to 30 days.
        $this->client->request('GET', '/admin/statistics?period=abc');
        $this->assertSelectorTextContains('.dz-periods [aria-current]', '30 jours');
        $this->assertSelectorCount(30, '.dz-chart-data tbody tr');

        $this->client->request('GET', '/admin/statistics?period=365');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(12, '.dz-chart-data tbody tr');
    }

    public function testPageWithoutVisitsIsReachableFromTheMenu(): void
    {
        $this->client->loginUser(UserFactory::new()->admin()->create());

        $this->client->request('GET', '/admin');
        $this->client->clickLink('Statistiques des visites');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.dz-empty', 'Aucune donnée');
    }

    public function testMemberCannotSeeTheStatistics(): void
    {
        $this->client->loginUser(UserFactory::createOne());

        $this->client->request('GET', '/admin/statistics');

        $this->assertResponseStatusCodeSame(403);
    }

    private function addVisit(string $date, string $page, string $ip, string $browser, string $country, bool $download = false): void
    {
        // The paths of these tests start with a locale of two letters.
        $visit = (new PageVisit($page, $ip, new \DateTimeImmutable($date)))
            ->setGlobalPage(substr($page, 3) ?: '/')
            ->setBrowser($browser)
            ->setOperatingSystem('Windows')
            ->setLocale('fr')
            ->setCountry($country)
            ->setDownload($download);
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($visit);
        $entityManager->flush();
    }

    /**
     * @return list<string>
     */
    private function getTexts(string $selector): array
    {
        return $this->client->getCrawler()->filter($selector)->each(static fn (Crawler $node): string => $node->text());
    }
}
