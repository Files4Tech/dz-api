<?php

namespace App\Tests\Controller\Account;

use App\Entity\Account\User;
use App\Factory\Account\UserFactory;
use App\Service\Account\BackupCodes;
use App\Factory\Api\ApiServiceFactory;
use Doctrine\ORM\EntityManagerInterface;
use OTPHP\TOTP;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class SecurityControllerTest extends WebTestCase
{
    use ResetDatabase;

    private const PASSWORD = 'mot-de-passe-de-test-2026';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // The CSRF tokens of this app are stateless: Symfony checks the Origin header.
        $this->client->setServerParameter('HTTP_ORIGIN', 'http://localhost');
        $this->clearFailedLogins();
    }

    protected function tearDown(): void
    {
        $this->clearFailedLogins();
        parent::tearDown();
    }

    public function testLoginPageIsDisplayed(): void
    {
        $this->client->request('GET', '/fr/login');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Connexion');
        $this->assertSelectorExists('form[action="/fr/login-check"] input[name="_username"]');
    }

    public function testAdministratorTypesTheCodeOfTheAppThenEntersTheAdminDashboard(): void
    {
        $this->createUser('admin@example.com', ['ROLE_ADMIN'], UserFactory::TOTP_SECRET);

        $this->logIn('/fr/login', 'admin@example.com', self::PASSWORD);
        $this->assertResponseRedirects('/fr/2fa');
        $this->client->followRedirect();
        $this->assertSelectorExists('form[action="/fr/2fa-check"] input[name="_auth_code"]');

        $this->client->submitForm('two-factor-submit', ['_auth_code' => TOTP::createFromSecret(UserFactory::TOTP_SECRET)->now()]);

        $this->assertResponseRedirects('/admin');
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
    }

    public function testWrongCodeOfTheAppKeepsTheUserOnTheForm(): void
    {
        $this->createUser('user@example.com', [], UserFactory::TOTP_SECRET);
        $this->logIn('/fr/login', 'user@example.com', self::PASSWORD);
        $this->client->request('GET', '/fr/2fa');
        $wrongCode = '000000' === TOTP::createFromSecret(UserFactory::TOTP_SECRET)->now() ? '111111' : '000000';

        $this->client->submitForm('two-factor-submit', ['_auth_code' => $wrongCode]);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-error', "Ce code n'est pas valide");
        $this->client->request('GET', '/fr/account');
        $this->assertResponseRedirects('/fr/2fa');
    }

    public function testBackupCodeReplacesTheCodeOfTheAppOnce(): void
    {
        $user = $this->createUser('user@example.com', [], UserFactory::TOTP_SECRET);
        $codes = (new BackupCodes())->renew($user);
        static::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->logIn('/fr/login', 'user@example.com', self::PASSWORD);
        $this->client->request('GET', '/fr/2fa');
        $this->client->submitForm('two-factor-submit', ['_auth_code' => $codes[0]]);
        $this->client->request('GET', '/fr/account');
        $this->assertResponseIsSuccessful();

        $this->client->getCookieJar()->clear();
        $this->logIn('/fr/login', 'user@example.com', self::PASSWORD);
        $this->client->request('GET', '/fr/2fa');
        $this->client->submitForm('two-factor-submit', ['_auth_code' => $codes[0]]);
        $this->client->request('GET', '/fr/account');
        $this->assertResponseRedirects('/fr/2fa');
    }

    public function testAdministratorWithoutTwoFactorAuthenticationEntersTheAdminDashboardWithAWarning(): void
    {
        $this->createUser('admin@example.com', ['ROLE_ADMIN']);

        $this->logIn('/fr/login', 'admin@example.com', self::PASSWORD);

        $this->assertResponseRedirects('/admin');
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.dz-two-factor-banner', 'Protégez votre compte.');
        $this->assertSelectorExists('.dz-two-factor-banner a[href="/fr/account/two-factor"]');
    }

    public function testUserIsRedirectedToTheAccountPageInTheLocaleOfTheLoginPage(): void
    {
        $this->createUser('user@example.com');

        $this->logIn('/en/login', 'user@example.com', self::PASSWORD);

        $this->assertResponseRedirects('/en/account');
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.details', 'user@example.com');
    }

    public function testMemberWhoDidNotConfirmTheAddressLogsInAndGoesToTheAccountPage(): void
    {
        ApiServiceFactory::createDefaults();
        $this->createUser('new@example.com')->setVerifiedAt(null);
        static::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->logIn('/en/login', 'new@example.com', self::PASSWORD);

        $this->assertResponseRedirects('/en/account');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.verify-banner', 'Confirm your email address.');
        $this->assertSelectorTextContains('.verify-banner', 'new@example.com');
        $this->assertSelectorExists('.token-item.is-locked button[disabled]');
    }

    public function testWrongPasswordShowsAnError(): void
    {
        $this->createUser('user@example.com');

        $this->logIn('/fr/login', 'user@example.com', 'wrong-password');

        $this->assertResponseRedirects('/fr/login');
        $this->client->followRedirect();
        $this->assertSelectorExists('.alert-error');
        $this->assertInputValueSame('_username', 'user@example.com');
    }

    public function testLoginIsBlockedAfterFiveFailedAttempts(): void
    {
        $this->createUser('user@example.com');

        for ($attempt = 1; $attempt <= 5; ++$attempt) {
            $this->logIn('/en/login', 'user@example.com', 'wrong-password');
        }
        // Even the right password is refused now.
        $this->logIn('/en/login', 'user@example.com', self::PASSWORD);

        $this->assertResponseRedirects('/en/login');
        $this->client->followRedirect();
        $this->assertSelectorExists('.alert-error');
        $this->assertNull(static::getContainer()->get('security.token_storage')->getToken()?->getUser());
    }

    public function testLogoutNeedsTheCsrfTokenOfTheLink(): void
    {
        $this->client->loginUser($this->createUser('user@example.com'));

        // A link or an image on another site has no token: the member stays logged in.
        $this->client->request('GET', '/logout');
        $this->client->request('GET', '/fr/account');
        $this->assertResponseIsSuccessful();

        $this->client->clickLink('Se déconnecter');
        $this->assertResponseRedirects();
        $this->assertResponseHeaderSame('Clear-Site-Data', '"cookies", "storage"');
        $this->client->request('GET', '/fr/account');
        $this->assertResponseRedirects('/fr/login');
    }

    public function testAnonymousVisitorIsSentToTheLoginPage(): void
    {
        $this->client->request('GET', '/admin');
        $this->assertResponseRedirects('/fr/login');

        $this->client->request('GET', '/ar/account');
        $this->assertResponseRedirects('/ar/login');
    }

    public function testUserWithoutAdminRoleCannotOpenTheAdminDashboard(): void
    {
        $this->client->loginUser($this->createUser('user@example.com'));

        $this->client->request('GET', '/admin');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testMemberWhoLogsInAfterAVisitOfTheAdminGoesToTheAccountPage(): void
    {
        // The firewall remembers /admin as the page to open after the login.
        $this->createUser('user@example.com');
        $this->client->request('GET', '/admin');

        $this->logIn('/fr/login', 'user@example.com', self::PASSWORD);

        $this->assertResponseRedirects('/fr/account');
    }

    public function testAdministratorWhoLogsInAfterAVisitOfAnAdminPageGoesBackToThisPage(): void
    {
        $this->createUser('admin@example.com', ['ROLE_ADMIN']);
        $this->client->request('GET', '/admin/statistics');

        $this->logIn('/fr/login', 'admin@example.com', self::PASSWORD);

        $this->assertResponseRedirects('http://localhost/admin/statistics');
    }

    public function testLoggedInUserIsRedirectedFromTheLoginPage(): void
    {
        $this->client->loginUser($this->createUser('user@example.com'));

        $this->client->request('GET', '/fr/login');

        $this->assertResponseRedirects('/fr/account');
    }

    public function testRememberedMemberConfirmsThePasswordThenOpensTheProtectedPage(): void
    {
        $this->createUser('user@example.com');
        $this->client->request('GET', '/fr/login');
        $this->client->submitForm('login-submit', [
            '_username' => 'user@example.com',
            '_password' => self::PASSWORD,
            '_remember_me' => true,
        ]);
        // The session is over: only the "remember me" cookie logs the member in.
        $this->client->getCookieJar()->expire('MOCKSESSID');
        $this->client->request('GET', '/fr/account');
        $this->assertResponseIsSuccessful();

        $this->client->request('GET', '/fr/account/two-factor');
        $this->assertResponseRedirects('/fr/login');
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Confirmez votre mot de passe');
        $this->assertInputValueSame('_username', 'user@example.com');
        $this->assertCheckboxChecked('_remember_me');

        $this->client->submitForm('login-submit', ['_password' => self::PASSWORD]);
        $this->assertResponseRedirects('/fr/account/two-factor');
        $this->client->followRedirect();
        $this->assertSelectorExists('img.two-factor-qr');
    }

    /**
     * The cache of the failed logins outlives the tests.
     */
    private function clearFailedLogins(): void
    {
        static::getContainer()->get('cache.login_throttling')->clear();
    }

    private function logIn(string $loginUrl, string $email, string $password): void
    {
        $this->client->request('GET', $loginUrl);
        $this->client->submitForm('login-submit', [
            '_username' => $email,
            '_password' => $password,
        ]);
    }

    /**
     * @param list<string> $roles
     */
    private function createUser(string $email, array $roles = [], ?string $totpSecret = null): User
    {
        $container = static::getContainer();
        $user = (new User())
            ->setEmail($email)
            ->setRoles($roles)
            ->setFirstName('Amine')
            ->setLastName('Benali')
            ->markAsVerified(new \DateTimeImmutable())
            ->setTotpSecret($totpSecret);
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));

        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
