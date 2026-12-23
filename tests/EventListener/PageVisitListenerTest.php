<?php

namespace App\Tests\EventListener;

use App\Entity\Analytics\PageVisit;
use App\Enum\Analytics\DeviceType;
use App\Enum\Analytics\VisitorType;
use App\Factory\Account\UserFactory;
use App\Factory\Api\ApiServiceFactory;
use App\Repository\Analytics\PageVisitRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class PageVisitListenerTest extends WebTestCase
{
    use ResetDatabase;

    private const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient(server: ['HTTP_USER_AGENT' => self::CHROME]);
    }

    public function testVisitOfAPageIsRecorded(): void
    {
        // The documentation page of a service exists only when the service is in the database.
        ApiServiceFactory::createDefaults();
        $this->client->request('GET', '/en/docs/holidays?utm_source=newsletter', server: ['HTTP_REFERER' => 'https://www.google.com/search?q=dz+api']);

        $visits = $this->findVisits();
        $this->assertCount(1, $visits);
        $this->assertSame('/en/docs/holidays', $visits[0]->getPage());
        $this->assertSame('/docs/holidays', $visits[0]->getGlobalPage());
        $this->assertSame('app_docs_service', $visits[0]->getRoute());
        $this->assertSame('en', $visits[0]->getLocale());
        $this->assertSame(VisitorType::Human, $visits[0]->getVisitorType());
        $this->assertNull($visits[0]->getBotName());
        $this->assertSame(DeviceType::Desktop, $visits[0]->getDevice());
        $this->assertSame('Chrome', $visits[0]->getBrowser());
        $this->assertSame('Windows', $visits[0]->getOperatingSystem());
        $this->assertSame('www.google.com', $visits[0]->getReferrer());
        $this->assertSame('127.0.0.1', $visits[0]->getIpAddress());
        $this->assertNull($visits[0]->getMember());
        $this->assertFalse($visits[0]->isDownload());
    }

    public function testGlobalPageIsTheSameInEveryLanguage(): void
    {
        foreach (['/fr/contact', '/en/contact', '/ar/contact'] as $path) {
            $this->client->request('GET', $path);
        }

        $visits = $this->findVisits();
        $this->assertSame(['/fr/contact', '/en/contact', '/ar/contact'], array_map(static fn (PageVisit $visit): string => $visit->getPage(), $visits));
        $this->assertSame(['/contact', '/contact', '/contact'], array_map(static fn (PageVisit $visit): string => $visit->getGlobalPage(), $visits));
    }

    public function testGlobalPageOfTheHomePageIsTheSameWithAndWithoutLocale(): void
    {
        foreach (['/', '/fr', '/ar'] as $path) {
            $this->client->request('GET', $path);
        }

        $visits = $this->findVisits();
        $this->assertSame(['/', '/fr', '/ar'], array_map(static fn (PageVisit $visit): string => $visit->getPage(), $visits));
        foreach ($visits as $visit) {
            $this->assertSame('/', $visit->getGlobalPage());
            $this->assertSame('app_home', $visit->getRoute());
        }
    }

    public function testVisitKeepsTheMemberWhoIsLoggedIn(): void
    {
        $member = UserFactory::createOne();
        $this->client->loginUser($member);
        $this->client->request('GET', '/fr/account');

        $visits = $this->findVisits();
        $this->assertCount(1, $visits);
        $this->assertSame($member->getId(), $visits[0]->getMember()?->getId());
    }

    public function testVisitsOfAnAdministratorAreMarked(): void
    {
        $this->client->request('GET', '/fr');
        $this->client->loginUser(UserFactory::new()->admin()->create());
        $this->client->request('GET', '/fr');

        $visits = $this->findVisits();
        $this->assertCount(2, $visits);
        $this->assertFalse($visits[0]->isAdmin());
        $this->assertTrue($visits[1]->isAdmin());
    }

    public function testVisitOfABotIsRecordedWithItsType(): void
    {
        $this->client->request('GET', '/fr', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']);

        $visits = $this->findVisits();
        $this->assertCount(1, $visits);
        $this->assertSame(VisitorType::SearchEngine, $visits[0]->getVisitorType());
        $this->assertSame('Googlebot', $visits[0]->getBotName());
        $this->assertNull($visits[0]->getDevice());
    }

    public function testDownloadOfAFileIsRecorded(): void
    {
        $this->client->request('GET', '/fr/tools/geojson-maps/algeria-wilayas.geojson');

        $visits = $this->findVisits();
        $this->assertCount(1, $visits);
        $this->assertTrue($visits[0]->isDownload());
        $this->assertSame('/tools/geojson-maps/algeria-wilayas.geojson', $visits[0]->getGlobalPage());
    }

    public function testOtherRequestsAreNotRecorded(): void
    {
        // A page that does not exist, the API and the back office.
        $this->client->request('GET', '/fr/unknown-page');
        $this->client->request('GET', '/api/v1/algerian-holidays/2027');
        $this->client->loginUser(UserFactory::new()->admin()->create());
        $this->client->request('GET', '/admin');

        $this->assertCount(0, $this->findVisits());
    }

    /**
     * @return list<PageVisit>
     */
    private function findVisits(): array
    {
        return static::getContainer()->get(PageVisitRepository::class)->findAll();
    }
}
