<?php

namespace App\Tests\Controller\Account;

use App\Entity\Account\User;
use App\Factory\Account\UserFactory;
use App\Factory\Api\ApiServiceFactory;
use App\Repository\Account\UserRepository;
use App\Repository\Api\ApiTokenRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class RegistrationControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    private const PASSWORD = 'Kx7!vQ2#mZp9@Lw4-dzapi';

    private KernelBrowser $client;

    private int $serviceCount;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->serviceCount = \count(ApiServiceFactory::createDefaults());
        // The CSRF tokens of this app are stateless: Symfony checks the Origin header.
        $this->client->setServerParameter('HTTP_ORIGIN', 'http://localhost');
    }

    public function testRegistrationPageIsLinkedFromTheLoginPage(): void
    {
        $this->client->request('GET', '/en/login');
        $this->client->clickLink('Create an account');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Create an account');
    }

    public function testHeaderLinksToTheRegistrationPageForVisitorsOnly(): void
    {
        $this->client->request('GET', '/en');
        $this->assertSelectorExists('header a[href="/en/register"]');

        $this->client->loginUser(UserFactory::createOne());
        $this->client->request('GET', '/en');
        $this->assertSelectorNotExists('header a[href="/en/register"]');
    }

    public function testEachAdministratorIsToldAboutANewMember(): void
    {
        UserFactory::new()->admin()->create(['email' => 'admin-fr@example.com', 'firstName' => 'Karim', 'locale' => 'fr']);
        UserFactory::new()->admin()->create(['email' => 'admin-ar@example.com', 'locale' => 'ar']);

        $this->register('new@example.com');

        // The confirmation email to the member, then one email to each administrator.
        $this->assertEmailCount(3);
        $toFrench = $this->getMailerMessage(1);
        $this->assertNotNull($toFrench);
        $this->assertEmailAddressContains($toFrench, 'To', 'admin-fr@example.com');
        $this->assertEmailSubjectContains($toFrench, 'Nouvel inscrit : new@example.com');
        $this->assertEmailHtmlBodyContains($toFrench, 'Bonjour Karim');
        $user = $this->findUser('new@example.com');
        $this->assertEmailHtmlBodyContains($toFrench, static::getContainer()->get(UrlGeneratorInterface::class)->generate('admin_user_detail', ['entityId' => $user?->getId()], UrlGeneratorInterface::ABSOLUTE_URL));
        $toArabic = $this->getMailerMessage(2);
        $this->assertNotNull($toArabic);
        $this->assertEmailAddressContains($toArabic, 'To', 'admin-ar@example.com');
        $this->assertEmailSubjectContains($toArabic, 'تسجيل جديد');
    }

    public function testNewMemberIsLoggedInWithTheServicesLockedUntilTheAddressIsConfirmed(): void
    {
        $this->register('new@example.com');

        $this->assertResponseRedirects('/en/account');
        $user = $this->findUser('new@example.com');
        $this->assertNotNull($user);
        $this->assertFalse($user->isVerified());
        $this->assertSame(['ROLE_USER'], $user->getRoles());
        $this->assertSame('en', $user->getLocale());
        $this->assertEmailCount(1);
        $this->assertEmailAddressContains($this->getMailerMessage(), 'To', 'new@example.com');

        $this->client->followRedirect();
        $this->assertSelectorTextContains('.verify-banner', 'Confirm your email address.');
        // Every active service is locked, whatever their number.
        $this->assertSelectorCount($this->serviceCount, '.token-item.is-locked');
        $this->assertSelectorCount($this->serviceCount, '.token-item button[disabled]');

        $this->client->request('GET', '/en');
        $this->assertSelectorCount($this->serviceCount, '#donnees .card-api.is-locked');
    }

    public function testLinkOfTheEmailConfirmsTheAddressAndUnlocksTheServices(): void
    {
        $this->register('new@example.com');
        $link = $this->confirmationLink();

        $this->client->request('GET', $link);

        $this->assertResponseRedirects('/en/account');
        $this->assertTrue($this->findUser('new@example.com')?->isVerified());
        $this->client->followRedirect();
        $this->assertSelectorNotExists('.verify-banner:not(.two-factor-banner)');
        $this->assertSelectorNotExists('.token-item.is-locked');
        // The member creates the tokens of the chosen services: none is created for them.
        $this->assertSame(0, static::getContainer()->get(ApiTokenRepository::class)->count());
    }

    public function testLinkWorksInABrowserWhereTheMemberIsNotLoggedIn(): void
    {
        $this->register('new@example.com');
        $link = $this->confirmationLink();
        $this->client->getCookieJar()->clear();

        $this->client->request('GET', $link);

        $this->assertResponseRedirects('/en/login');
        $this->assertTrue($this->findUser('new@example.com')?->isVerified());
    }

    public function testModifiedLinkIsRefused(): void
    {
        $this->register('new@example.com');
        $link = $this->confirmationLink();

        $this->client->request('GET', preg_replace('#_hash=[^&]+#', '_hash=forged', $link));
        $this->assertResponseStatusCodeSame(404);

        $this->client->request('GET', preg_replace('#/verify/(\d+)/#', '/verify/999/', $link));
        $this->assertResponseStatusCodeSame(404);

        $this->assertFalse($this->findUser('new@example.com')?->isVerified());
    }

    public function testLinkExpiresAfter24Hours(): void
    {
        self::mockTime('2026-12-09 12:00');
        $this->register('new@example.com');
        $link = $this->confirmationLink();

        self::mockTime('2026-12-10 12:01');
        $this->client->request('GET', $link);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSelectorTextContains('h1', 'Invalid or expired link');
    }

    public function testBannerSendsTheLinkAgain(): void
    {
        $this->register('new@example.com');
        $crawler = $this->client->followRedirect();

        $this->client->submit($crawler->filter('.verify-banner form')->form());

        $this->assertResponseRedirects('http://localhost/en/account');
        // The email of the registration, then the one of the banner.
        $this->assertEmailCount(2);
        $this->assertEmailAddressContains($this->getMailerMessage(1), 'To', 'new@example.com');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.verify-banner', 'A new link was just sent.');
    }

    public function testConfirmedMemberSeesNoBanner(): void
    {
        $this->client->loginUser(UserFactory::createOne());

        $this->client->request('GET', '/en');

        $this->assertSelectorNotExists('.verify-banner:not(.two-factor-banner)');
        $this->assertSelectorNotExists('#donnees .card.is-locked');
    }

    public function testFormCannotCreateAnAdministrator(): void
    {
        $crawler = $this->client->request('GET', '/en/register');
        $values = $crawler->selectButton('register-submit')->form([
            'registration_form[firstName]' => 'Amine',
            'registration_form[lastName]' => 'Benali',
            'registration_form[email]' => 'intruder@example.com',
            'registration_form[plainPassword][first]' => self::PASSWORD,
            'registration_form[plainPassword][second]' => self::PASSWORD,
            'registration_form[agreePrivacy]' => true,
        ])->getPhpValues();
        $values['registration_form']['roles'] = ['ROLE_ADMIN'];

        $this->client->request('POST', '/en/register', $values);

        // The form refuses a field it does not know.
        $this->assertResponseStatusCodeSame(422);
        $this->assertNull($this->findUser('intruder@example.com'));
    }

    public function testLoggedInAdministratorIsSentToTheBackOffice(): void
    {
        $this->client->loginUser(UserFactory::new()->admin()->create());

        $this->client->request('GET', '/en/register');

        $this->assertResponseRedirects('/admin');
    }

    public function testAddressOfAnExistingAccountIsRefused(): void
    {
        UserFactory::createOne(['email' => 'taken@example.com']);

        $this->register('taken@example.com');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.field-errors', 'An account already exists with this address.');
        $this->assertEmailCount(0);
    }

    public function testPrivacyPolicyMustBeAccepted(): void
    {
        $this->register('new@example.com', agreePrivacy: false);

        $this->assertResponseStatusCodeSame(422);
        $this->assertNull($this->findUser('new@example.com'));
    }

    public function testBotThatFillsTheHoneypotCreatesNothing(): void
    {
        $this->register('bot@example.com', website: 'https://spam.example');

        $this->assertResponseRedirects('/en');
        $this->assertNull($this->findUser('bot@example.com'));
        $this->assertEmailCount(0);
    }

    private function register(string $email, bool $agreePrivacy = true, string $website = ''): void
    {
        $this->client->request('GET', '/en/register');
        $values = [
            'registration_form[firstName]' => 'Amine',
            'registration_form[lastName]' => 'Benali',
            'registration_form[email]' => $email,
            'registration_form[plainPassword][first]' => self::PASSWORD,
            'registration_form[plainPassword][second]' => self::PASSWORD,
            'registration_form[website]' => $website,
        ];
        if ($agreePrivacy) {
            $values['registration_form[agreePrivacy]'] = true;
        }
        $this->client->submitForm('register-submit', $values);
    }

    private function confirmationLink(): string
    {
        $html = (string) $this->getMailerMessage()?->getHtmlBody();
        $this->assertSame(1, preg_match('#href="(http://localhost/en/register/verify/[^"]+)"#', $html, $match));

        return html_entity_decode($match[1]);
    }

    private function findUser(string $email): ?User
    {
        static::getContainer()->get('doctrine')->getManager()->clear();

        return static::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]);
    }
}
