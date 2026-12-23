<?php

namespace App\Tests\Api\Territory;

use App\Entity\Territory\AlgerianCommune;
use App\Entity\Territory\AlgerianDaira;
use App\Entity\Territory\AlgerianWilaya;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Repository\Analytics\ApiCallRepository;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class LocateApiTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $services = ApiServiceFactory::createDefaults();
        ApiTokenFactory::createOne(['service' => $services[ApiServices::LOCATE], 'plainToken' => 'dzapi_locate']);
        ApiTokenFactory::createOne(['service' => $services[ApiServices::COMMUNES], 'plainToken' => 'dzapi_communes']);
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_locate');

        $oran = (new AlgerianWilaya())->setCode('31')->setNameFr('Oran')->setNameEn('Oran')->setNameAr('وهران');
        $daira = (new AlgerianDaira())->setCode('3108')->setSlug('oran')->setNameFr('Oran')->setNameEn('Oran')->setNameAr('وهران');
        $oran->addDaira($daira);
        // The slug ends with the code of the wilaya when another commune has the same name.
        $commune = (new AlgerianCommune())->setCode('3122')->setSlug('oran-31')->setNameFr('Oran')->setNameEn('Oran')->setNameAr('وهران');
        $oran->addCommune($commune);
        $daira->addCommune($commune);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        foreach ([$oran, $daira, $commune] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
        $entityManager->clear();
    }

    public function testCommuneOfAPosition(): void
    {
        $this->client->request('GET', '/api/v1/locate?lat=35.6971&lon=-0.6337');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');
        $name = ['fr' => 'Oran', 'en' => 'Oran', 'ar' => 'وهران'];
        $this->assertEquals([
            'code' => '3122',
            'slug' => 'oran-31',
            'name' => $name,
            'wilaya' => ['code' => '31', 'name' => $name],
            'daira' => ['code' => '3108', 'name' => $name],
        ], json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR));
    }

    public function testPositionIsNotRecorded(): void
    {
        $this->client->request('GET', '/api/v1/locate?lat=35.6971&lon=-0.6337');

        $calls = static::getContainer()->get(ApiCallRepository::class)->findAll();
        $this->assertCount(1, $calls);
        $this->assertSame('/api/v1/locate', $calls[0]->getPath());
    }

    public function testPositionOutsideAlgeriaIsNotFound(): void
    {
        $this->client->request('GET', '/api/v1/locate?lat=36.8065&lon=10.1815');

        $this->assertResponseStatusCodeSame(404);
        $this->assertStringNotContainsString('36.8065', (string) $this->client->getResponse()->getContent());
    }

    #[DataProvider('invalidQueries')]
    public function testInvalidPositionIsRefused(string $query, string $parameter): void
    {
        $this->client->request('GET', '/api/v1/locate'.$query);

        $this->assertResponseStatusCodeSame(400);
        $error = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertStringStartsWith(\sprintf('The "%s" parameter', $parameter), $error['detail']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidQueries(): iterable
    {
        yield 'no position' => ['', 'lat'];
        yield 'no longitude' => ['?lat=35.6971', 'lon'];
        yield 'a comma' => ['?lat=35,6971&lon=-0.6337', 'lat'];
        yield 'a latitude above 90' => ['?lat=95&lon=3', 'lat'];
        yield 'an array' => ['?lat=35.6971&lon[]=3', 'lon'];
    }

    public function testTokenOfAnotherServiceIsRefused(): void
    {
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_communes');

        $this->client->request('GET', '/api/v1/locate?lat=35.6971&lon=-0.6337');

        $this->assertResponseStatusCodeSame(403);
    }
}
