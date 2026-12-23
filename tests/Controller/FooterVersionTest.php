<?php

namespace App\Tests\Controller;

use App\Factory\Account\UserFactory;
use App\Factory\Docs\ChangelogVersionFactory;
use App\Service\Docs\SiteVersion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class FooterVersionTest extends WebTestCase
{
    use ResetDatabase;

    public function testVisitorSeesTheHighestVersionWithoutALink(): void
    {
        $client = static::createClient();
        ChangelogVersionFactory::createOne(['version' => '1.10.0']);
        ChangelogVersionFactory::createOne(['version' => '1.9.0']);

        $client->request('GET', '/fr');

        $this->assertSelectorTextSame('footer span.footer-version', 'v1.10.0');
        $this->assertSelectorNotExists('footer a.footer-version');
    }

    public function testAdministratorOpensTheChangelogFromTheVersion(): void
    {
        $client = static::createClient();
        ChangelogVersionFactory::createOne(['version' => '1.3.0']);
        $client->loginUser(UserFactory::new()->admin()->create());

        $client->request('GET', '/en/contact');

        $this->assertSelectorTextSame('footer a.footer-version[href="/en/docs/changelog"]', 'v1.3.0');
    }

    public function testNoVersionShowsNothing(): void
    {
        $client = static::createClient();
        $client->request('GET', '/fr');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('.footer-version');
    }

    public function testCachedVersionChangesWithTheChangelog(): void
    {
        self::bootKernel();
        $siteVersion = static::getContainer()->get(SiteVersion::class);
        $this->assertNull($siteVersion->getLatest());

        $version = ChangelogVersionFactory::createOne(['version' => '1.3.0']);
        $this->assertSame('1.3.0', $siteVersion->getLatest());

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $version->setVersion('1.4.0');
        $entityManager->flush();
        $this->assertSame('1.4.0', $siteVersion->getLatest());

        $entityManager->remove($version);
        $entityManager->flush();
        $this->assertNull($siteVersion->getLatest());
    }
}
