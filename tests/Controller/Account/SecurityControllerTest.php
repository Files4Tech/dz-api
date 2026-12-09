<?php

namespace App\Tests\Controller\Account;

use App\Entity\Account\User;
use App\Factory\Api\ApiServiceFactory;
use Doctrine\ORM\EntityManagerInterface;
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
    }

    public function testLoginPageIsDisplayed(): void
    {
        $this->client->request('GET', '/fr/login');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Connexion');
        $this->assertSelectorExists('form[action="/fr/login-check"] input[name="_username"]');
    }

    public function testAdministratorIsRedirectedToTheAdminDashboard(): void
    {
        $this->createUser('admin@example.com', ['ROLE_ADMIN']);

        $this->logIn('/fr/login', 'admin@example.com', self::PASSWORD);

        $this->assertResponseRedirects('/admin');
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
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

    public function testLoggedInUserIsRedirectedFromTheLoginPage(): void
    {
        $this->client->loginUser($this->createUser('user@example.com'));

        $this->client->request('GET', '/fr/login');

        $this->assertResponseRedirects('/fr/account');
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
    private function createUser(string $email, array $roles = []): User
    {
        $container = static::getContainer();
        $user = (new User())
            ->setEmail($email)
            ->setRoles($roles)
            ->setFirstName('Amine')
            ->setLastName('Benali')
            ->markAsVerified(new \DateTimeImmutable());
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));

        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
