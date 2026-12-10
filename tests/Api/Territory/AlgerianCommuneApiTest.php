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

final class AlgerianCommuneApiTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $services = ApiServiceFactory::createDefaults();
        ApiTokenFactory::createOne(['service' => $services[ApiServices::COMMUNES], 'plainToken' => 'dzapi_communes']);
        ApiTokenFactory::createOne(['service' => $services[ApiServices::DAIRAS], 'plainToken' => 'dzapi_dairas']);
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_communes');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $algiers = (new AlgerianWilaya())->setCode('16')->setNameFr('Alger')->setNameEn('Algiers')->setNameAr('الجزائر');
        $oran = (new AlgerianWilaya())->setCode('31')->setNameFr('Oran')->setNameEn('Oran')->setNameAr('وهران');
        $babElOuedDaira = (new AlgerianDaira())->setCode('1601')->setSlug('bab-el-oued')
            ->setNameFr('Bab El Oued')->setNameEn('Bab El Oued')->setNameAr('باب الوادي');
        $sidiMhamed = (new AlgerianDaira())->setCode('1602')->setSlug('sidi-m-hamed')
            ->setNameFr("Sidi M'hamed")->setNameEn("Sidi M'hamed")->setNameAr('سيدي امحمد');
        $oranDaira = (new AlgerianDaira())->setCode('3101')->setSlug('oran')
            ->setNameFr('Oran')->setNameEn('Oran')->setNameAr('وهران');
        $algiers->addDaira($babElOuedDaira)->addDaira($sidiMhamed);
        $oran->addDaira($oranDaira);

        $entities = [$algiers, $oran, $babElOuedDaira, $sidiMhamed, $oranDaira];
        foreach ([
            [$babElOuedDaira, '1602', 'bab-el-oued', 'Bab El Oued', 'باب الوادي'],
            [$babElOuedDaira, '1603', 'bologhine', 'Bologhine', 'بولوغين'],
            [$sidiMhamed, '1601', 'alger-centre', 'Alger Centre', 'الجزائر الوسطى'],
            [$oranDaira, '3101', 'oran', 'Oran', 'وهران'],
        ] as [$daira, $code, $slug, $nameFr, $nameAr]) {
            $commune = (new AlgerianCommune())->setCode($code)->setSlug($slug)->setNameFr($nameFr)->setNameEn($nameFr)->setNameAr($nameAr);
            $daira->getWilaya()?->addCommune($commune);
            $daira->addCommune($commune);
            $entities[] = $commune;
        }
        // A commune without a code is not in the API: the next import gives it one.
        $withoutCode = (new AlgerianCommune())->setNameFr('Nouvelle')->setNameEn('Nouvelle')->setNameAr('جديدة');
        $sidiMhamed->addCommune($withoutCode);
        $entities[] = $withoutCode;

        foreach ($entities as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
        $entityManager->clear();
    }

    public function testAllCommunesAreSortedByCode(): void
    {
        $communes = $this->getJson('/api/v1/communes');

        $this->assertSame(['1601', '1602', '1603', '3101'], array_column($communes, 'code'));
        $this->assertEquals([
            'code' => '1602',
            'slug' => 'bab-el-oued',
            'name' => ['fr' => 'Bab El Oued', 'en' => 'Bab El Oued', 'ar' => 'باب الوادي'],
            'wilaya' => ['code' => '16', 'name' => ['fr' => 'Alger', 'en' => 'Algiers', 'ar' => 'الجزائر']],
            'daira' => ['code' => '1601', 'name' => ['fr' => 'Bab El Oued', 'en' => 'Bab El Oued', 'ar' => 'باب الوادي']],
        ], $communes[1]);
    }

    public function testCommunesOfAWilayaOrOfADaira(): void
    {
        $this->assertSame(['1601', '1602', '1603'], array_column($this->getJson('/api/v1/communes?wilaya=16'), 'code'));
        $this->assertSame(['3101'], array_column($this->getJson('/api/v1/communes?wilaya=031'), 'code'));
        $this->assertSame(['1602', '1603'], array_column($this->getJson('/api/v1/communes?daira=1601'), 'code'));
        $this->assertSame(['1602', '1603'], array_column($this->getJson('/api/v1/communes?wilaya=16&daira=1601'), 'code'));
        $this->assertSame([], $this->getJson('/api/v1/communes?wilaya=31&daira=1601'));
        $this->assertSame([], $this->getJson('/api/v1/communes?wilaya=99'));
        $this->assertSame([], $this->getJson('/api/v1/communes?daira=9999'));
    }

    public function testInvalidParametersAreRefused(): void
    {
        $this->client->request('GET', '/api/v1/communes?wilaya=alger');
        $this->assertResponseStatusCodeSame(400);

        $this->client->request('GET', '/api/v1/communes?daira=16');
        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString('daira', (string) $this->client->getResponse()->getContent());
    }

    public function testCommuneIsFoundByItsCodeOrItsSlug(): void
    {
        $commune = $this->getJson('/api/v1/communes/1603');

        $this->assertSame('bologhine', $commune['slug']);
        $this->assertSame($commune, $this->getJson('/api/v1/communes/slug/bologhine'));

        $this->client->request('GET', '/api/v1/communes/1699');
        $this->assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/api/v1/communes/slug/unknown');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testTokenOfAnotherServiceIsRefused(): void
    {
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_dairas');

        $this->client->request('GET', '/api/v1/communes');
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/api/v1/communes/1601');
        $this->assertResponseStatusCodeSame(403);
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
