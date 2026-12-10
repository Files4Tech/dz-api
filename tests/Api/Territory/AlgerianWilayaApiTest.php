<?php

namespace App\Tests\Api\Territory;

use App\Entity\Territory\AlgerianCommune;
use App\Entity\Territory\AlgerianDaira;
use App\Entity\Territory\AlgerianWilaya;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class AlgerianWilayaApiTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        ApiTokenFactory::createOne(['service' => ApiServiceFactory::createDefaults()[ApiServices::WILAYAS], 'plainToken' => 'dzapi_test']);
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_test');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $adrar = (new AlgerianWilaya())->setCode('01')->setNameFr('Adrar')->setNameEn('Adrar')->setNameAr('أدرار');
        $algiers = (new AlgerianWilaya())->setCode('16')->setNameFr('Alger')->setNameEn('Algiers')->setNameAr('الجزائر')
            ->setArea(1190.0)->setPopulation(2988145)->setPopulationYear(2008);
        $centre = (new AlgerianCommune())->setNameFr('Alger Centre')->setNameEn('Alger Centre')->setNameAr('الجزائر الوسطى');
        $babElOued = (new AlgerianCommune())->setNameFr('Bab El Oued')->setNameEn('Bab El Oued')->setNameAr('باب الوادي');
        $sidiMhamed = (new AlgerianDaira())->setNameFr("Sidi M'hamed")->setNameEn("Sidi M'hamed")->setNameAr('سيدي امحمد');
        $babElOuedDaira = (new AlgerianDaira())->setNameFr('Bab El Oued')->setNameEn('Bab El Oued')->setNameAr('باب الوادي');
        $algiers->addDaira($sidiMhamed)->addDaira($babElOuedDaira)
            ->addCommune($babElOued)->addCommune($centre)->setChefLieu($centre);
        $sidiMhamed->addCommune($centre);
        $babElOuedDaira->addCommune($babElOued);

        foreach ([$adrar, $algiers, $sidiMhamed, $babElOuedDaira, $centre, $babElOued] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
        $entityManager->clear();
    }

    public function testWilayaIsFoundByItsCodeWithoutItsDairasAndCommunes(): void
    {
        $wilaya = $this->getJson('/api/v1/wilayas/16');

        $this->assertEquals([
            'code' => '16',
            'name' => ['fr' => 'Alger', 'en' => 'Algiers', 'ar' => 'الجزائر'],
            'chefLieu' => ['fr' => 'Alger Centre', 'en' => 'Alger Centre', 'ar' => 'الجزائر الوسطى'],
            'area' => 1190,
            'population' => 2988145,
            'populationYear' => 2008,
            'dairaCount' => 2,
            'communeCount' => 2,
        ], $wilaya);
    }

    public function testListOfWilayasHasTheSameFields(): void
    {
        $wilayas = $this->getJson('/api/v1/wilayas');

        $this->assertSame(['01', '16'], array_column($wilayas, 'code'));
        $this->assertSame($this->getJson('/api/v1/wilayas/16'), $wilayas[1]);
        $this->assertSame(2, $wilayas[1]['dairaCount']);
        $this->assertSame(2, $wilayas[1]['communeCount']);
        $this->assertNull($wilayas[0]['area']);
        $this->assertNull($wilayas[0]['chefLieu']);
    }

    public function testZerosOnTheLeftOfTheCodeAreIgnored(): void
    {
        $adrar = $this->getJson('/api/v1/wilayas/01');
        $this->assertSame($adrar, $this->getJson('/api/v1/wilayas/1'));
        $this->assertSame($adrar, $this->getJson('/api/v1/wilayas/001'));
        $this->assertSame('01', $adrar['code']);

        $this->assertSame('16', $this->getJson('/api/v1/wilayas/016')['code']);
        $this->assertSame('16', $this->getJson('/api/v1/wilayas/0016')['code']);
    }

    public function testUnknownOrInvalidCodeIsNotFound(): void
    {
        $this->client->request('GET', '/api/v1/wilayas/99');
        $this->assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/api/v1/wilayas/116');
        $this->assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/api/v1/wilayas/0');
        $this->assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/api/v1/wilayas/abc');
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * @return array<mixed>
     */
    private function getJson(string $url): array
    {
        $this->client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
