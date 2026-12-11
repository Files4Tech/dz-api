<?php

namespace App\Tests\Controller\Account;

use App\Entity\Account\User;
use App\Factory\Account\UserFactory;
use App\Repository\Account\UserRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Zenstruck\Foundry\Test\ResetDatabase;

final class AccountEmailControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    private KernelBrowser $client;

    private int $userId;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $user = UserFactory::createOne(['email' => 'old@example.com']);
        $this->userId = (int) $user->getId();
        $this->client->loginUser($user);
    }

    public function testAccountPageLinksToTheChange(): void
    {
        $this->client->request('GET', '/en/account');
        $this->client->clickLink('Change');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Change the email address');
    }

    public function testNewAddressWaitsForTheClickOnTheLink(): void
    {
        $this->requestChange('new@example.com');

        $this->assertResponseRedirects('/en/account');
        $user = $this->user();
        $this->assertSame('old@example.com', $user->getEmail());
        $this->assertSame('new@example.com', $user->getPendingEmail());
        $this->assertTrue($user->isVerified());
        $this->assertEmailCount(1);
        $this->assertEmailAddressContains($this->getMailerMessage(), 'To', 'new@example.com');

        $this->client->followRedirect();
        $this->assertSelectorTextContains('.details-pending', 'new@example.com');
    }

    public function testLinkChangesTheAddressAndKeepsTheMemberLoggedIn(): void
    {
        $this->requestChange('new@example.com');
        $link = $this->confirmationLink();

        $this->client->request('GET', $link);

        $this->assertResponseRedirects('/en/account');
        // The link to the new address, then the notice to the old one.
        $this->assertEmailCount(2);
        $this->assertEmailAddressContains($this->getMailerMessage(1), 'To', 'old@example.com');
        $user = $this->user();
        $this->assertSame('new@example.com', $user->getEmail());
        $this->assertNull($user->getPendingEmail());

        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.details', 'new@example.com');
    }

    public function testLinkExpiresAfter24Hours(): void
    {
        self::mockTime('2026-12-09 12:00');
        $this->requestChange('new@example.com');
        $link = $this->confirmationLink();

        self::mockTime('2026-12-10 12:01');
        $this->client->request('GET', $link);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('old@example.com', $this->user()->getEmail());
    }

    public function testOnlyTheLastLinkWorks(): void
    {
        $this->requestChange('first@example.com');
        $firstLink = $this->confirmationLink();
        $this->requestChange('second@example.com');

        $this->client->request('GET', $firstLink);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('old@example.com', $this->user()->getEmail());
    }

    public function testWrongPasswordIsRefused(): void
    {
        $this->requestChange('new@example.com', 'wrong-password');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.field-errors', 'The password is wrong.');
        $this->assertNull($this->user()->getPendingEmail());
        $this->assertEmailCount(0);
    }

    public function testAddressOfAnotherAccountIsRefused(): void
    {
        UserFactory::createOne(['email' => 'taken@example.com']);

        $this->requestChange('taken@example.com');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.field-errors', 'An account already exists with this address.');
        $this->assertEmailCount(0);
    }

    public function testChangeCanBeCancelled(): void
    {
        $this->requestChange('new@example.com');
        $crawler = $this->client->followRedirect();

        $this->client->submit($crawler->filter('.details-pending form')->form());

        $this->assertResponseRedirects('/en/account');
        $this->assertNull($this->user()->getPendingEmail());
    }

    private function requestChange(string $newEmail, string $password = UserFactory::DEFAULT_PASSWORD): void
    {
        $this->client->request('GET', '/en/account/email');
        $this->client->submitForm('email-submit', [
            'change_email_form[newEmail]' => $newEmail,
            'change_email_form[currentPassword]' => $password,
        ]);
    }

    private function confirmationLink(): string
    {
        $html = (string) $this->getMailerMessage()?->getHtmlBody();
        $this->assertSame(1, preg_match('#href="(http://localhost/en/account/email/confirm/[^"]+)"#', $html, $match));

        return html_entity_decode($match[1]);
    }

    private function user(): User
    {
        static::getContainer()->get('doctrine')->getManager()->clear();

        return static::getContainer()->get(UserRepository::class)->find($this->userId);
    }
}
