<?php

namespace App\Tests\Controller\Account;

use App\Entity\Account\User;
use App\Entity\Account\UserLogin;
use App\Entity\Analytics\ApiCall;
use App\Entity\Api\ApiService;
use App\Entity\Api\ApiToken;
use App\Factory\Account\UserFactory;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Repository\Api\ApiTokenRepository;
use App\Service\Analytics\IpLocation;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class AccountControllerTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    private User $user;

    /**
     * @var array<string, ApiService>
     */
    private array $services;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->services = ApiServiceFactory::createDefaults();
        $this->user = UserFactory::createOne();
        $this->client->loginUser($this->user);
    }

    public function testMemberCreatesATokenAndSeesItOnce(): void
    {
        $this->submitTokenForm('/fr/account/tokens/holidays');

        $plainToken = $this->client->getCrawler()->filter('.token-value')->text();
        $this->assertStringStartsWith(ApiToken::PREFIX, $plainToken);
        $tokenId = $this->client->getCrawler()->filter('.token-value')->attr('id');
        $this->assertSelectorExists('.token-new button[data-copy-target="'.$tokenId.'"]');
        $token = $this->tokenRepository()->findOneByPlainToken($plainToken);
        $this->assertSame($this->user->getId(), $token?->getUser()->getId());
        $this->assertSame(ApiServices::HOLIDAYS, $token->getService()->getSlug());

        // An example to copy, with the token and a call of the service.
        $example = $this->client->getCrawler()->filter('.token-new [role="tabpanel"]')->text();
        $this->assertStringContainsString('curl -H "Authorization: Bearer '.$plainToken.'"', $example);
        $this->assertStringNotContainsString('export', $example);
        $this->assertStringContainsString('http://localhost/api/v1/algerian-holidays/2027', $example);

        $this->client->request('GET', '/fr/account');
        $this->assertSelectorNotExists('.token-value');
        $this->assertSelectorNotExists('.token-new');
        $this->assertSelectorTextContains('.token-list', substr($plainToken, 0, 12));
    }

    public function testRegeneratingATokenStopsTheOldOne(): void
    {
        ApiTokenFactory::createOne(['user' => $this->user, 'service' => $this->services[ApiServices::HOLIDAYS], 'plainToken' => 'dzapi_old']);

        $this->submitTokenForm('/fr/account/tokens/holidays');

        $newToken = $this->client->getCrawler()->filter('.token-value')->text();
        $this->assertNull($this->tokenRepository()->findOneByPlainToken('dzapi_old'));
        $this->assertNotNull($this->tokenRepository()->findOneByPlainToken($newToken));
        $this->assertSame(1, $this->tokenRepository()->count(['user' => $this->user->getId()]));
    }

    public function testMemberDeletesAToken(): void
    {
        ApiTokenFactory::createOne(['user' => $this->user, 'service' => $this->services[ApiServices::WILAYAS]]);

        $this->submitTokenForm('/fr/account/tokens/wilayas/delete');

        $this->assertSelectorTextContains('.alert-success', 'Le token a été supprimé.');
        $this->assertSame(0, $this->tokenRepository()->count(['user' => $this->user->getId()]));
    }

    public function testAccountShowsTheUsageOfTheApi(): void
    {
        $tokenId = ApiTokenFactory::createOne(['user' => $this->user, 'service' => $this->services[ApiServices::HOLIDAYS]])->getId();
        $this->client->request('GET', '/fr/account');
        $this->assertSelectorTextContains('.token-quota-bar', '0 appels sur 1000');
        $this->assertSelectorTextContains('#usage', "Aucun appel à l'API");

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $token = $entityManager->find(ApiToken::class, $tokenId);
        foreach ([[200, '-1 minute'], [404, '-1 minute'], [200, '-5 days'], [200, '-40 days']] as [$statusCode, $date]) {
            $call = new ApiCall('GET', '/api/v1/algerian-holidays/2027', $statusCode, '203.0.113.7', new \DateTimeImmutable($date));
            $entityManager->persist($call->setToken($token));
        }
        $entityManager->flush();

        $this->client->request('GET', '/fr/account');
        $this->assertSelectorTextContains('.usage-totals', '3');
        $this->assertSelectorCount(30, '.usage-chart g');
    }

    public function testSettingsShowTheLastLoginAndTheHistory(): void
    {
        $chrome = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
        $this->createLogin($this->user, '2026-03-01 09:15', true, $chrome, '203.0.113.7', new IpLocation('DZ', 'Oran'));
        $this->createLogin($this->user, '2026-03-02 22:40', false);
        $this->createLogin(UserFactory::createOne(), '2026-03-03 10:00', true, null, '198.51.100.9');

        $this->client->request('GET', '/fr/account');

        // A failed attempt is not the last login.
        $this->assertSelectorTextContains('.details', '01/03/2026 09:15');
        $this->assertSelectorCount(2, '.login-item');
        $this->assertSelectorTextContains('.login-item:first-child', 'Échouée');
        $this->assertSelectorTextContains('.login-item:last-child', 'Chrome · Windows · Oran');
        $this->assertSelectorTextSame('.login-item:last-child .login-ip code', '203.0.113.7');
        // The flag of the country is before the IP address, and its name is the title of the flag.
        $this->assertSelectorTextNotContains('.login-item:last-child .token-meta:not(.login-ip)', 'Algérie');
        $this->assertSelectorTextSame('.login-item:last-child .login-ip svg title', 'Algérie');
        $this->assertAnySelectorTextNotContains('.login-item', '198.51.100.9');
    }

    public function testMemberSuspendsATokenAndReactivatesIt(): void
    {
        ApiTokenFactory::createOne(['user' => $this->user, 'service' => $this->services[ApiServices::WILAYAS], 'plainToken' => 'dzapi_wilayas']);

        $this->submitTokenForm('/fr/account/tokens/wilayas/suspend');
        $this->assertSelectorTextContains('.token-list', 'Suspendu');
        $this->assertTrue($this->tokenRepository()->findOneByPlainToken('dzapi_wilayas')?->isSuspended());

        $this->submitTokenForm('/fr/account/tokens/wilayas/resume');
        $this->assertSelectorTextContains('.token-list', 'Actif');
        // The same key works again.
        $this->assertTrue($this->tokenRepository()->findOneByPlainToken('dzapi_wilayas')?->isUsable());
    }

    public function testRegeneratingASuspendedTokenGivesAKeyThatWorks(): void
    {
        ApiTokenFactory::new()->suspended()->create(['user' => $this->user, 'service' => $this->services[ApiServices::WILAYAS], 'plainToken' => 'dzapi_leaked']);

        $this->submitTokenForm('/fr/account/tokens/wilayas');

        $this->assertNull($this->tokenRepository()->findOneByPlainToken('dzapi_leaked'));
        $newToken = $this->tokenRepository()->findOneByPlainToken($this->client->getCrawler()->filter('.token-value')->text());
        $this->assertTrue($newToken?->isUsable());
    }

    public function testRevokedTokenCanBeNeitherReplacedNorDeleted(): void
    {
        ApiTokenFactory::new()->revoked()->create(['user' => $this->user, 'service' => $this->services[ApiServices::WILAYAS], 'plainToken' => 'dzapi_revoked']);
        $crawler = $this->client->request('GET', '/fr/account');
        $this->assertSelectorNotExists('form[action="/fr/account/tokens/wilayas"]');
        $csrfToken = $crawler->filter('form[action="/fr/account/tokens/holidays"] input[name="_token"]')->attr('value');

        foreach (['/fr/account/tokens/wilayas', '/fr/account/tokens/wilayas/delete', '/fr/account/tokens/wilayas/suspend', '/fr/account/tokens/wilayas/resume'] as $url) {
            $this->client->request('POST', $url, ['_token' => $csrfToken]);
            $this->client->followRedirect();
            $this->assertSelectorExists('.alert-error');
        }

        $this->assertTrue($this->tokenRepository()->findOneByPlainToken('dzapi_revoked')?->isRevoked());
    }

    public function testMemberWhoDidNotConfirmTheAddressCannotCreateAToken(): void
    {
        $user = UserFactory::new()->unverified()->create();
        $this->client->loginUser($user);

        $this->client->request('GET', '/fr/account');
        $this->assertSelectorExists('.token-item.is-locked button[disabled]');

        // The disabled button does not protect the action: the controller checks too.
        $this->submitTokenForm('/fr/account/tokens/holidays');

        $this->assertSelectorExists('.alert-error');
        $this->assertSame(0, $this->tokenRepository()->count(['user' => $user->getId()]));
    }

    public function testFormWithoutCsrfTokenIsRefused(): void
    {
        $this->client->request('POST', '/fr/account/tokens/holidays', ['_token' => 'invalid']);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame(0, $this->tokenRepository()->count(['user' => $this->user->getId()]));
    }

    private function submitTokenForm(string $action): void
    {
        $crawler = $this->client->request('GET', '/fr/account');
        $this->client->submit($crawler->filter(\sprintf('form[action="%s"]', $action))->form());

        $this->assertResponseRedirects('/fr/account');
        $this->client->followRedirect();
    }

    private function createLogin(User $user, string $date, bool $successful, ?string $userAgent = null, ?string $ip = null, ?IpLocation $location = null): void
    {
        $login = (new UserLogin())
            ->setUser($user)
            ->setLoggedInAt(new \DateTimeImmutable($date))
            ->setSuccessful($successful)
            ->setUserAgent($userAgent)
            ->setIpAddress($ip);
        if (null !== $location) {
            $login->setLocation($location);
        }

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($login);
        $entityManager->flush();
    }

    /**
     * Give it the id of a user, not the user: after a request, Foundry makes the user a lazy
     * object, and Doctrine then reads an empty id.
     */
    private function tokenRepository(): ApiTokenRepository
    {
        return static::getContainer()->get(ApiTokenRepository::class);
    }
}
