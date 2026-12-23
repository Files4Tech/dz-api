<?php

namespace App\Tests\Controller\Admin\Docs;

use App\Factory\Account\UserFactory;
use App\Factory\Docs\ChangelogVersionFactory;
use App\Repository\Docs\ChangelogVersionRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Form;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ChangelogVersionCrudControllerTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->loginUser(UserFactory::new()->admin()->create());
    }

    public function testMenuOpensTheVersions(): void
    {
        ChangelogVersionFactory::createOne(['version' => '1.0.0']);

        $this->client->request('GET', '/admin');
        $this->client->clickLink('Nouveautés');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', '1.0.0');
    }

    public function testAdministratorAddsAVersionThatTheChangelogShows(): void
    {
        $this->client->submit($this->newForm([
            'version' => '1.4.0',
            'changesFr' => "API : un changement.\nOutils : un autre changement.",
            'changesEn' => "API: a change.\nTools: another change.",
            'changesAr' => '',
        ]));
        $this->assertResponseRedirects();

        $version = static::getContainer()->get(ChangelogVersionRepository::class)->findOneBy(['version' => '1.4.0']);
        $this->assertSame(['API: a change.', 'Tools: another change.'], $version?->getChanges('en'));

        $this->client->request('GET', '/en/docs/changelog');
        $this->assertSelectorTextContains('.changelog > li:first-child h2', 'Version 1.4.0');
    }

    public function testVersionMustBeUnique(): void
    {
        ChangelogVersionFactory::createOne(['version' => '1.0.0']);

        $this->client->submit($this->newForm(['version' => '1.0.0']));

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'Cette version existe déjà.');
    }

    public function testVersionMustHaveThreeNumbers(): void
    {
        $this->client->submit($this->newForm(['version' => 'v1.1']));

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'trois nombres séparés par des points');
    }

    /**
     * @param array<string, string> $values
     */
    private function newForm(array $values): Form
    {
        $url = static::getContainer()->get(UrlGeneratorInterface::class)->generate('admin_changelog_version_new');
        $crawler = $this->client->request('GET', $url);
        $this->assertResponseIsSuccessful();

        $values += [
            'releasedAt' => '2026-12-15',
            'changesFr' => 'Un changement.',
            'changesEn' => 'A change.',
            'changesAr' => 'تغيير.',
        ];
        $fields = [];
        foreach ($values as $name => $value) {
            $fields['ChangelogVersion['.$name.']'] = $value;
        }

        return $crawler->filter('button[value="saveAndReturn"]')->form($fields);
    }
}
