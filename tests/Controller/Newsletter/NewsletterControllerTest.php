<?php

namespace App\Tests\Controller\Newsletter;

use App\Entity\Newsletter\NewsletterSubscriber;
use App\Repository\Newsletter\NewsletterSubscriberRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class NewsletterControllerTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // The CSRF tokens of this app are stateless: Symfony checks the Origin header.
        $this->client->setServerParameter('HTTP_ORIGIN', 'http://localhost');
    }

    public function testHomePageHasTheNewsletterForm(): void
    {
        $this->client->request('GET', '/en');

        $this->assertSelectorExists('#newsletter form[action="/en/newsletter"] input[type="email"]');
        // The unsubscribe page is offered in the emails only.
        $this->assertSelectorNotExists('footer a[href="/en/newsletter/unsubscribe"]');
    }

    public function testSubscriptionSendsAConfirmationEmail(): void
    {
        $this->subscribe('/ar', 'New@Example.com');

        $this->assertResponseRedirects('/ar#newsletter');
        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertEmailAddressContains($email, 'To', 'new@example.com');

        $subscriber = $this->findSubscriber('new@example.com');
        $this->assertSame('ar', $subscriber->getLocale());
        $this->assertFalse($subscriber->isConfirmed());
        $this->assertEmailHtmlBodyContains($email, '/ar/newsletter/confirm/'.$subscriber->getToken());
        // A person who did not ask for the subscription can refuse it.
        $this->assertEmailHtmlBodyContains($email, '/ar/newsletter/unsubscribe/'.$subscriber->getToken());

        $this->client->followRedirect();
        $this->assertSelectorExists('#newsletter .alert-success');
    }

    public function testConfirmationNeedsAClickOnThePage(): void
    {
        $subscriber = $this->createSubscriber('user@example.com', confirmed: false);

        $this->client->request('GET', '/fr/newsletter/confirm/'.$subscriber->getToken());

        // The robots of the mailboxes open the link: it must not confirm anything.
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Confirmez votre abonnement');
        $this->assertFalse($this->findSubscriber('user@example.com')->isConfirmed());

        $this->client->submitForm('confirm-submit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Abonnement confirmé');
        $this->assertTrue($this->findSubscriber('user@example.com')->isActive());
    }

    public function testUnknownLinkShowsAnError(): void
    {
        $this->client->request('GET', '/fr/newsletter/confirm/'.str_repeat('a', 64));

        $this->assertResponseStatusCodeSame(404);
        $this->assertSelectorTextContains('h1', 'Lien invalide');
    }

    public function testConfirmedAddressGetsTheSameAnswerAndNoEmail(): void
    {
        $this->createSubscriber('user@example.com');

        $this->subscribe('/fr', 'user@example.com');

        $this->assertResponseRedirects('/fr#newsletter');
        $this->assertEmailCount(0);
        $this->client->followRedirect();
        $this->assertSelectorExists('#newsletter .alert-success');
    }

    public function testAddressThatUnsubscribedMustConfirmAgain(): void
    {
        $subscriber = $this->createSubscriber('user@example.com');
        $subscriber->unsubscribe(new \DateTimeImmutable());
        static::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->subscribe('/en', 'user@example.com');

        $this->assertEmailCount(1);
        $subscriber = $this->findSubscriber('user@example.com');
        $this->assertFalse($subscriber->isUnsubscribed());
        $this->assertFalse($subscriber->isConfirmed());
        $this->assertSame('en', $subscriber->getLocale());
    }

    public function testInvalidAddressAndBotAreNotSaved(): void
    {
        $this->subscribe('/fr', 'not-an-email');
        $this->client->followRedirect();
        $this->assertSelectorExists('#newsletter .alert-error');

        $this->client->request('GET', '/fr');
        $this->client->submitForm('newsletter-submit', [
            'newsletter_subscription[email]' => 'bot@example.com',
            'newsletter_subscription[website]' => 'https://spam.example.com',
        ]);

        $this->assertEmailCount(0);
        $this->assertSame(0, static::getContainer()->get(NewsletterSubscriberRepository::class)->count());
    }

    public function testOpeningTheUnsubscribeLinkDoesNotUnsubscribe(): void
    {
        $subscriber = $this->createSubscriber('user@example.com');

        $this->client->request('GET', '/fr/newsletter/unsubscribe/'.$subscriber->getToken());

        $this->assertResponseIsSuccessful();
        $this->assertTrue($this->findSubscriber('user@example.com')->isActive());

        $this->client->submitForm('unsubscribe-submit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Vous êtes désabonné');
        $this->assertTrue($this->findSubscriber('user@example.com')->isUnsubscribed());
    }

    public function testOneClickUnsubscribeOfTheMailboxes(): void
    {
        $subscriber = $this->createSubscriber('user@example.com');
        // Gmail and Outlook send no Origin header.
        $this->client->setServerParameter('HTTP_ORIGIN', '');

        $this->client->request('POST', '/en/newsletter/unsubscribe/'.$subscriber->getToken(), ['List-Unsubscribe' => 'One-Click']);

        $this->assertResponseIsSuccessful();
        $this->assertTrue($this->findSubscriber('user@example.com')->isUnsubscribed());
    }

    public function testUnsubscribeRequestSendsThePersonalLink(): void
    {
        $subscriber = $this->createSubscriber('user@example.com');

        $this->client->request('GET', '/fr/newsletter/unsubscribe');
        $this->client->submitForm('unsubscribe-request-submit', ['unsubscribe_request[email]' => 'user@example.com']);

        $this->assertResponseRedirects('/fr/newsletter/unsubscribe');
        $this->assertEmailCount(1);
        $this->assertEmailHtmlBodyContains($this->getMailerMessage(), '/fr/newsletter/unsubscribe/'.$subscriber->getToken());
    }

    public function testUnsubscribeRequestOfAnUnknownAddressSendsNothing(): void
    {
        $this->client->request('GET', '/fr/newsletter/unsubscribe');
        $this->client->submitForm('unsubscribe-request-submit', ['unsubscribe_request[email]' => 'nobody@example.com']);

        // The same message as for a subscribed address.
        $this->assertResponseRedirects('/fr/newsletter/unsubscribe');
        $this->assertEmailCount(0);
    }

    private function subscribe(string $homeUrl, string $email): void
    {
        $this->client->request('GET', $homeUrl);
        $this->client->submitForm('newsletter-submit', ['newsletter_subscription[email]' => $email]);
    }

    private function createSubscriber(string $email, bool $confirmed = true): NewsletterSubscriber
    {
        $subscriber = (new NewsletterSubscriber())->setEmail($email)->setLocale('fr');
        if ($confirmed) {
            $subscriber->confirm(new \DateTimeImmutable());
        }
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($subscriber);
        $entityManager->flush();

        return $subscriber;
    }

    private function findSubscriber(string $email): NewsletterSubscriber
    {
        static::getContainer()->get(EntityManagerInterface::class)->clear();
        $subscriber = static::getContainer()->get(NewsletterSubscriberRepository::class)->findOneByEmail($email);
        $this->assertNotNull($subscriber);

        return $subscriber;
    }
}
