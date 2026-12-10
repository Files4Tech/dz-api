<?php

namespace App\Tests\Service\Analytics;

use App\Entity\Analytics\PageVisit;
use App\Factory\Account\UserFactory;
use App\Service\Analytics\IpLocator;
use App\Service\Analytics\TrafficRecorder;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Zenstruck\Foundry\Test\ResetDatabase;

final class TrafficRecorderTest extends KernelTestCase
{
    use ResetDatabase;

    public function testTraceIsSavedWithTheLocationOfItsAddressAndItsMember(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $member = UserFactory::createOne();
        $locator = new IpLocator(
            new MockHttpClient([new JsonMockResponse(['country_code' => 'DZ', 'as_name' => 'Djezzy'])]),
            new ArrayAdapter(),
            new NullLogger(),
            'https://ip.example.com/IP_VALUE',
        );
        $recorder = new TrafficRecorder($entityManager, $locator, new NullLogger());

        $recorder->record((new PageVisit('/fr/docs', '41.200.0.1', new \DateTimeImmutable('2026-12-09 10:00')))->setMember($member));
        $recorder->save();
        $entityManager->clear();

        $visits = $entityManager->getRepository(PageVisit::class)->findAll();
        $this->assertCount(1, $visits);
        $this->assertSame('DZ', $visits[0]->getCountry());
        $this->assertSame('Djezzy', $visits[0]->getFai());
        $this->assertSame($member->getId(), $visits[0]->getMember()?->getId());

        // The traces are saved once.
        $recorder->save();
        $this->assertSame(1, $entityManager->getRepository(PageVisit::class)->count());
    }
}
