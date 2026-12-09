<?php

namespace App\Tests\Controller\Account;

use App\Api\ApiServices;
use App\Entity\Account\User;
use App\Entity\Api\ApiService;
use App\Entity\Api\ApiToken;
use App\Factory\Account\UserFactory;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Repository\Api\ApiTokenRepository;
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
        $token = $this->tokenRepository()->findOneByPlainToken($plainToken);
        $this->assertSame($this->user->getId(), $token?->getUser()->getId());
        $this->assertSame(ApiServices::HOLIDAYS, $token->getService()->getSlug());

        $this->client->request('GET', '/fr/account');
        $this->assertSelectorNotExists('.token-value');
        $this->assertSelectorTextContains('.token-list', substr($plainToken, 0, 12));
    }

    public function testRegeneratingATokenStopsTheOldOne(): void
    {
        ApiTokenFactory::createOne(['user' => $this->user, 'service' => $this->services[ApiServices::HOLIDAYS], 'plainToken' => 'dzapi_old']);

        $this->submitTokenForm('/fr/account/tokens/holidays');

        $newToken = $this->client->getCrawler()->filter('.token-value')->text();
        $this->assertNull($this->tokenRepository()->findOneByPlainToken('dzapi_old'));
        $this->assertNotNull($this->tokenRepository()->findOneByPlainToken($newToken));
        $this->assertSame(1, $this->tokenRepository()->count(['user' => $this->user]));
    }

    public function testMemberDeletesAToken(): void
    {
        ApiTokenFactory::createOne(['user' => $this->user, 'service' => $this->services[ApiServices::WILAYAS]]);

        $this->submitTokenForm('/fr/account/tokens/wilayas/delete');

        $this->assertSelectorTextContains('.alert-success', 'Le token a été supprimé.');
        $this->assertSame(0, $this->tokenRepository()->count(['user' => $this->user]));
    }

    public function testRevokedTokenCanBeNeitherReplacedNorDeleted(): void
    {
        ApiTokenFactory::new()->revoked()->create(['user' => $this->user, 'service' => $this->services[ApiServices::WILAYAS], 'plainToken' => 'dzapi_revoked']);
        $crawler = $this->client->request('GET', '/fr/account');
        $this->assertSelectorNotExists('form[action="/fr/account/tokens/wilayas"]');
        $csrfToken = $crawler->filter('form[action="/fr/account/tokens/holidays"] input[name="_token"]')->attr('value');

        foreach (['/fr/account/tokens/wilayas', '/fr/account/tokens/wilayas/delete'] as $url) {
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
        $this->assertSame(0, $this->tokenRepository()->count(['user' => $user]));
    }

    public function testFormWithoutCsrfTokenIsRefused(): void
    {
        $this->client->request('POST', '/fr/account/tokens/holidays', ['_token' => 'invalid']);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame(0, $this->tokenRepository()->count(['user' => $this->user]));
    }

    private function submitTokenForm(string $action): void
    {
        $crawler = $this->client->request('GET', '/fr/account');
        $this->client->submit($crawler->filter(\sprintf('form[action="%s"]', $action))->form());

        $this->assertResponseRedirects('/fr/account');
        $this->client->followRedirect();
    }

    private function tokenRepository(): ApiTokenRepository
    {
        return static::getContainer()->get(ApiTokenRepository::class);
    }
}
