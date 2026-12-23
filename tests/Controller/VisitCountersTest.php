<?php

namespace App\Tests\Controller;

use App\Entity\Analytics\ArchivedVisitCount;
use App\Entity\Analytics\PageVisit;
use App\Enum\Analytics\VisitorType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Zenstruck\Foundry\Test\ResetDatabase;

final class VisitCountersTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    public function testFooterShowsTheVisitsSinceTheStartOfTodayAndOnline(): void
    {
        self::mockTime('2026-12-12 15:00:00');
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        // 1 000 visits deleted by the purge, 2 visits of last month, 4 visits today (3 visitors in
        // the last 5 minutes: 2 browsers behind one IP address, and another IP address), a download,
        // which is not a page visit, and the visit of an administrator, which counts only online.
        $entityManager->persist((new ArchivedVisitCount('/', false))->add(1000));
        $entityManager->persist((new ArchivedVisitCount('/tools/svg-maps/algeria-wilayas.svg', true))->add(50));
        foreach (['2026-11-01 10:00', '2026-11-02 10:00'] as $date) {
            $entityManager->persist(new PageVisit('/fr', '10.0.0.1', new \DateTimeImmutable($date)));
        }
        $entityManager->persist(new PageVisit('/fr', '10.0.0.1', new \DateTimeImmutable('2026-12-12 08:00')));
        $entityManager->persist((new PageVisit('/fr/docs', '10.0.0.2', new \DateTimeImmutable('2026-12-12 14:57')))->setUserAgent('Chrome'));
        $entityManager->persist((new PageVisit('/fr/contact', '10.0.0.2', new \DateTimeImmutable('2026-12-12 14:58')))->setUserAgent('Firefox'));
        $entityManager->persist(new PageVisit('/en', '10.0.0.3', new \DateTimeImmutable('2026-12-12 14:58')));
        $entityManager->persist((new PageVisit('/fr/tools/svg-maps/algeria-wilayas.svg', '10.0.0.4', new \DateTimeImmutable('2026-12-12 14:59')))->setDownload(true));
        $entityManager->persist((new PageVisit('/fr/contact', '10.0.0.5', new \DateTimeImmutable('2026-12-12 14:59')))->setAdmin(true));
        // The bots count nowhere.
        $entityManager->persist((new PageVisit('/fr/contact', '10.0.0.6', new \DateTimeImmutable('2026-12-12 14:59')))->setVisitorType(VisitorType::Bot));
        $entityManager->flush();

        $client->request('GET', '/fr');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.visit-counters-line', "1\u{202F}006 visites");
        $this->assertSelectorTextContains('.visit-counters-line', '4 aujourd\'hui');
        $this->assertSelectorTextContains('.visit-counters-line', '4 en ligne');

        // The visit of /fr is recorded after its response, so it is in the next count.
        $client->request('GET', '/en');
        $this->assertSelectorTextContains('.visit-counters-line', '1,007 visits');
    }

    public function testToolPageShowsItsDownloads(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist((new ArchivedVisitCount('/tools/svg-maps/algeria-wilayas.svg', true))->add(10));
        $entityManager->persist((new PageVisit('/ar/tools/svg-maps/algeria-wilayas-names-ar.svg', '10.0.0.1', new \DateTimeImmutable()))->setGlobalPage('/tools/svg-maps/algeria-wilayas-names-ar.svg')->setDownload(true));
        $entityManager->persist((new PageVisit('/fr/tools/geojson-maps/algeria-wilayas.geojson', '10.0.0.1', new \DateTimeImmutable()))->setGlobalPage('/tools/geojson-maps/algeria-wilayas.geojson')->setDownload(true));
        $entityManager->flush();

        $client->request('GET', '/fr/tools/svg-maps');
        $this->assertSelectorTextContains('.tool-download-count', '11 téléchargements');

        $client->request('GET', '/en/tools/geojson-maps');
        $this->assertSelectorTextContains('.tool-download-count', '1 download');

        // A tool without a download shows no counter.
        $client->request('GET', '/fr/tools/territory-data');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('.tool-download-count');
    }
}
