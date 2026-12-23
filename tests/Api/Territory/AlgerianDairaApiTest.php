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

final class AlgerianDairaApiTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $services = ApiServiceFactory::createDefaults();
        ApiTokenFactory::createOne(['service' => $services[ApiServices::DAIRAS], 'plainToken' => 'dzapi_dairas']);
        ApiTokenFactory::createOne(['service' => $services[ApiServices::WILAYAS], 'plainToken' => 'dzapi_wilayas']);
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_dairas');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $algiers = (new AlgerianWilaya())->setCode('16')->setNameFr('Alger')->setNameEn('Algiers')->setNameAr('الجزائر');
        $constantine = (new AlgerianWilaya())->setCode('25')->setNameFr('Constantine')->setNameEn('Constantine')->setNameAr('قسنطينة');
        $sidiMhamed = (new AlgerianDaira())->setCode('1601')->setSlug('sidi-m-hamed')
            ->setNameFr("Sidi M'hamed")->setNameEn("Sidi M'hamed")->setNameAr('سيدي امحمد');
        $elKhroub = (new AlgerianDaira())->setCode('2502')->setSlug('el-khroub')
            ->setNameFr('El Khroub')->setNameEn('El Khroub')->setNameAr('الخروب');
        $constantineDaira = (new AlgerianDaira())->setCode('2501')->setSlug('constantine')
            ->setNameFr('Constantine')->setNameEn('Constantine')->setNameAr('قسنطينة');
        $algiers->addDaira($sidiMhamed);
        $constantine->addDaira($elKhroub)->addDaira($constantineDaira);

        $communes = [];
        foreach ([
            [$elKhroub, '2503', 'Ouled Rahmoun', 'أولاد رحمون'],
            [$elKhroub, '2502', 'El Khroub', 'الخروب'],
            [$constantineDaira, '2501', 'Constantine', 'قسنطينة'],
            [$sidiMhamed, '1601', 'Alger Centre', 'الجزائر الوسطى'],
        ] as [$daira, $code, $nameFr, $nameAr]) {
            $commune = (new AlgerianCommune())->setCode($code)->setSlug(strtolower(str_replace(' ', '-', $nameFr)))
                ->setNameFr($nameFr)->setNameEn($nameFr)->setNameAr($nameAr);
            $daira->addCommune($commune);
            $communes[] = $commune;
        }

        foreach ([$algiers, $constantine, $sidiMhamed, $elKhroub, $constantineDaira, ...$communes] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
        $entityManager->clear();
    }

    public function testAllDairasAreSortedByCode(): void
    {
        $dairas = $this->getJson('/api/v1/dairas');

        $this->assertSame(['1601', '2501', '2502'], array_column($dairas, 'code'));
        $this->assertEquals([
            'code' => '2502',
            'slug' => 'el-khroub',
            'name' => ['fr' => 'El Khroub', 'en' => 'El Khroub', 'ar' => 'الخروب'],
            'wilaya' => ['code' => '25', 'name' => ['fr' => 'Constantine', 'en' => 'Constantine', 'ar' => 'قسنطينة']],
            'communeCount' => 2,
        ], $dairas[2]);
    }

    public function testDairasOfOneWilaya(): void
    {
        $this->assertSame(['2501', '2502'], array_column($this->getJson('/api/v1/dairas?wilaya=25'), 'code'));
        // The zeros on the left are ignored, as for the wilayas.
        $this->assertSame(['1601'], array_column($this->getJson('/api/v1/dairas?wilaya=016'), 'code'));
        $this->assertSame([], $this->getJson('/api/v1/dairas?wilaya=99'));
        $this->assertSame([], $this->getJson('/api/v1/dairas?wilaya=125'));
    }

    public function testWilayaParameterMustBeANumber(): void
    {
        $this->client->request('GET', '/api/v1/dairas?wilaya=constantine');

        $this->assertResponseStatusCodeSame(400);
        $this->assertStringContainsString('wilaya', (string) $this->client->getResponse()->getContent());
    }

    public function testDairaIsFoundByItsCode(): void
    {
        $daira = $this->getJson('/api/v1/dairas/2501');

        $this->assertSame('constantine', $daira['slug']);
        $this->assertSame(1, $daira['communeCount']);

        $this->client->request('GET', '/api/v1/dairas/2599');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testDairaIsFoundByItsSlug(): void
    {
        $this->assertSame($this->getJson('/api/v1/dairas/2502'), $this->getJson('/api/v1/dairas/slug/el-khroub'));

        $this->client->request('GET', '/api/v1/dairas/slug/unknown');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testCommunesOfADairaAreSortedByName(): void
    {
        $communes = $this->getJson('/api/v1/dairas/2502/communes');

        $this->assertSame(['El Khroub', 'Ouled Rahmoun'], array_column(array_column($communes, 'name'), 'fr'));
        // The same fields as in the API of the communes.
        $this->assertEqualsCanonicalizing(['code', 'slug', 'name', 'wilaya', 'daira'], array_keys($communes[0]));
        $this->assertSame('2502', $communes[0]['daira']['code']);

        $this->client->request('GET', '/api/v1/dairas/2599/communes');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testTokenOfAnotherServiceIsRefused(): void
    {
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_wilayas');

        $this->client->request('GET', '/api/v1/dairas');
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/api/v1/dairas/2502/communes');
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
