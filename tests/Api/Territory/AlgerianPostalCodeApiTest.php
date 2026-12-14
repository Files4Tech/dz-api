<?php

namespace App\Tests\Api\Territory;

use App\Entity\Territory\AlgerianCommune;
use App\Entity\Territory\AlgerianPostalCode;
use App\Entity\Territory\AlgerianWilaya;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class AlgerianPostalCodeApiTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $services = ApiServiceFactory::createDefaults();
        ApiTokenFactory::createOne(['service' => $services[ApiServices::POSTAL_CODES], 'plainToken' => 'dzapi_postal_codes']);
        ApiTokenFactory::createOne(['service' => $services[ApiServices::COMMUNES], 'plainToken' => 'dzapi_communes']);
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_postal_codes');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $wilaya = (new AlgerianWilaya())->setCode('59')->setNameFr('Aflou')->setNameEn('Aflou')->setNameAr('أفلو');
        $aflou = (new AlgerianCommune())->setCode('5901')->setSlug('aflou')->setNameFr('Aflou')->setNameEn('Aflou')->setNameAr('أفلو');
        $brida = (new AlgerianCommune())->setCode('5903')->setSlug('brida')->setNameFr('Brida')->setNameEn('Brida')->setNameAr('بريدة');
        $wilaya->addCommune($aflou)->addCommune($brida);
        $entities = [
            $wilaya, $aflou, $brida,
            (new AlgerianPostalCode())->setCode('03020')->setPlaces(['Aflou Hay El Gaada'])->addCommune($aflou)->addCommune($brida),
            (new AlgerianPostalCode())->setCode('03001')->setPlaces(['Aflou', 'Bouzertala'])->addCommune($aflou),
            (new AlgerianPostalCode())->setCode('16200')->setPlaces(['Unknown']),
        ];
        foreach ($entities as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
        $entityManager->clear();
    }

    public function testOnePostalCode(): void
    {
        $name = ['fr' => 'Aflou', 'en' => 'Aflou', 'ar' => 'أفلو'];

        $this->assertEquals([
            'code' => '03001',
            'places' => ['Aflou', 'Bouzertala'],
            'communes' => [['code' => '5901', 'name' => $name, 'wilaya' => ['code' => '59', 'name' => $name]]],
        ], $this->getJson('/api/v1/postal-codes/03001'));
        $this->assertSame([], $this->getJson('/api/v1/postal-codes/16200')['communes']);

        $this->client->request('GET', '/api/v1/postal-codes/99999');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testPostalCodesAreSortedAndFiltered(): void
    {
        $this->assertSame(['03001', '03020', '16200'], array_column($this->getJson('/api/v1/postal-codes'), 'code'));
        $this->assertSame(['03001', '03020'], array_column($this->getJson('/api/v1/postal-codes?wilaya=59'), 'code'));
        $this->assertSame([], $this->getJson('/api/v1/postal-codes?wilaya=3'));
        $this->assertSame([], $this->getJson('/api/v1/postal-codes?commune=9999'));

        $codes = $this->getJson('/api/v1/postal-codes?commune=5903');
        $this->assertSame(['03020'], array_column($codes, 'code'));
        // The filter does not hide the other commune of the postal code.
        $this->assertSame(['5901', '5903'], array_column($codes[0]['communes'], 'code'));
    }

    public function testInvalidParametersAreRefused(): void
    {
        $this->client->request('GET', '/api/v1/postal-codes?wilaya=aflou');
        $this->assertResponseStatusCodeSame(400);

        $this->client->request('GET', '/api/v1/postal-codes?commune=59');
        $this->assertResponseStatusCodeSame(400);
    }

    public function testTokenOfAnotherServiceIsRefused(): void
    {
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_communes');

        $this->client->request('GET', '/api/v1/postal-codes/03001');

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @return array<mixed>
     */
    private function getJson(string $url): array
    {
        $this->client->request('GET', $url);

        $this->assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
