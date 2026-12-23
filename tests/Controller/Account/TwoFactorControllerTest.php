<?php

namespace App\Tests\Controller\Account;

use App\Entity\Account\User;
use App\Factory\Account\UserFactory;
use App\Repository\Account\UserRepository;
use Doctrine\DBAL\Connection;
use OTPHP\TOTP;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class TwoFactorControllerTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;
    private User $user;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->setServerParameter('HTTP_ORIGIN', 'http://localhost');
        $this->user = UserFactory::createOne(['email' => 'membre@example.com']);
        $this->client->loginUser($this->user);
    }

    public function testMemberTurnsTheTwoFactorAuthenticationOnWithACodeOfTheApp(): void
    {
        $crawler = $this->client->request('GET', '/fr/account/two-factor');
        $this->assertSelectorExists('img.two-factor-qr[src^="data:image/svg+xml"]');
        $secret = $crawler->filter('.two-factor-secret')->text();

        $this->client->submitForm('two-factor-enable', ['code' => TOTP::createFromSecret($secret)->now()]);

        $this->assertResponseRedirects('/fr/account/two-factor');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'La double authentification est activée');
        $this->assertSame($secret, $this->reloadUser()->getTotpSecret());

        // The backup codes are shown once.
        $this->assertSelectorCount(8, '.backup-codes code');
        $this->assertTrue($this->reloadUser()->isBackupCode($this->client->getCrawler()->filter('.backup-codes code')->first()->text()));
        $this->client->request('GET', '/fr/account/two-factor');
        $this->assertSelectorNotExists('.backup-codes');

        // The database keeps the secret encrypted with APP_STORAGE_KEY.
        $stored = static::getContainer()->get(Connection::class)
            ->fetchOne('SELECT totp_secret FROM `user` WHERE email = ?', ['membre@example.com']);
        $this->assertStringStartsWith('ENC1:', $stored);
        $this->assertStringNotContainsString($secret, $stored);
    }

    public function testTheSecretStaysTheSameAfterAWrongCode(): void
    {
        $secret = $this->client->request('GET', '/fr/account/two-factor')->filter('.two-factor-secret')->text();
        $wrongCode = '000000' === TOTP::createFromSecret($secret)->now() ? '111111' : '000000';

        $this->client->submitForm('two-factor-enable', ['code' => $wrongCode]);

        $this->assertResponseRedirects('/fr/account/two-factor');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-error', "Ce code n'est pas valide");
        $this->assertSame($secret, $this->client->getCrawler()->filter('.two-factor-secret')->text());
        $this->assertNull($this->reloadUser()->getTotpSecret());
    }

    public function testMemberTurnsItOffWithThePassword(): void
    {
        $this->setSecret(UserFactory::TOTP_SECRET);

        $this->client->request('GET', '/fr/account/two-factor');
        $this->client->submitForm('two-factor-disable', ['password' => 'wrong password']);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-error', "Le mot de passe n'est pas correct");
        $this->assertNotNull($this->reloadUser()->getTotpSecret());

        $this->client->submitForm('two-factor-disable', ['password' => UserFactory::DEFAULT_PASSWORD]);
        $this->assertResponseRedirects('/fr/account');
        $this->assertNull($this->reloadUser()->getTotpSecret());
    }

    public function testMemberGetsNewBackupCodesWithThePassword(): void
    {
        $this->setSecret(UserFactory::TOTP_SECRET);

        $this->client->request('GET', '/fr/account/two-factor');
        $this->client->submitForm('two-factor-backup-codes', ['password' => 'wrong password']);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-error', "Le mot de passe n'est pas correct");
        $this->assertSame(0, $this->reloadUser()->countBackupCodes());

        $this->client->submitForm('two-factor-backup-codes', ['password' => UserFactory::DEFAULT_PASSWORD]);
        $this->client->followRedirect();
        $this->assertSelectorCount(8, '.backup-codes code');
        $this->assertSame(8, $this->reloadUser()->countBackupCodes());
    }

    public function testAccountPageShowsTheStateOfTheTwoFactorAuthentication(): void
    {
        $this->client->request('GET', '/fr/account');
        $this->assertSelectorTextContains('.details', 'Désactivée');
        $this->assertSelectorExists('.two-factor-banner a[href="/fr/account/two-factor"]');
        // The page that turns it on does not repeat the warning.
        $this->client->request('GET', '/fr/account/two-factor');
        $this->assertSelectorNotExists('.two-factor-banner');

        $this->setSecret(UserFactory::TOTP_SECRET);
        $this->client->request('GET', '/fr/account');
        $this->assertSelectorTextContains('.details', 'Activée');
        $this->assertSelectorNotExists('.two-factor-banner');
    }

    private function setSecret(string $secret): void
    {
        $user = $this->reloadUser()->setTotpSecret($secret);
        static::getContainer()->get('doctrine')->getManager()->flush();
        $this->client->loginUser($user);
    }

    private function reloadUser(): User
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $entityManager->clear();

        return static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'membre@example.com'])
            ?? throw new \LogicException('The user of the test is missing.');
    }
}
