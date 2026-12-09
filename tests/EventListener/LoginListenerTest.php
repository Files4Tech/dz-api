<?php

namespace App\Tests\EventListener;

use App\Entity\Account\UserLogin;
use App\Factory\Account\UserFactory;
use App\Repository\Account\UserLoginRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class LoginListenerTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient(server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/133.0']);
        // The CSRF tokens of this app are stateless: Symfony checks the Origin header.
        $this->client->setServerParameter('HTTP_ORIGIN', 'http://localhost');
        UserFactory::createOne(['email' => 'user@example.com']);
    }

    public function testSuccessfulLoginIsRecorded(): void
    {
        $this->logIn('user@example.com', UserFactory::DEFAULT_PASSWORD);

        $login = $this->findLogin();
        $this->assertTrue($login->isSuccessful());
        $this->assertSame('user@example.com', $login->getUser()?->getEmail());
        $this->assertSame('127.0.0.1', $login->getIpAddress());
        $this->assertStringContainsString('Firefox', (string) $login->getUserAgent());
    }

    public function testFailedLoginIsRecordedWithTheMember(): void
    {
        $this->logIn('user@example.com', 'wrong-password');

        $login = $this->findLogin();
        $this->assertFalse($login->isSuccessful());
        $this->assertSame('user@example.com', $login->getUser()?->getEmail());
    }

    public function testFailedLoginWithAnUnknownAddressKeepsTheAddress(): void
    {
        $this->logIn('nobody@example.com', 'wrong-password');

        $login = $this->findLogin();
        $this->assertFalse($login->isSuccessful());
        $this->assertNull($login->getUser());
        $this->assertSame('nobody@example.com', $login->getIdentifier());
    }

    public function testRequestsOfALoggedInMemberAreNotLogins(): void
    {
        $this->client->loginUser(UserFactory::createOne());
        $this->client->request('GET', '/fr/account');

        $this->assertSame(0, static::getContainer()->get(UserLoginRepository::class)->count());
    }

    private function logIn(string $email, string $password): void
    {
        $this->client->request('GET', '/fr/login');
        $this->client->submitForm('login-submit', ['_username' => $email, '_password' => $password]);
    }

    private function findLogin(): UserLogin
    {
        $logins = static::getContainer()->get(UserLoginRepository::class)->findAll();
        $this->assertCount(1, $logins);

        return $logins[0];
    }
}
