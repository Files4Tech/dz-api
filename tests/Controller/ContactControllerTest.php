<?php

namespace App\Tests\Controller;

use App\Entity\Contact\ContactMessage;
use App\Factory\Account\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ContactControllerTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // The CSRF tokens of this app are stateless: Symfony checks the Origin header.
        $this->client->setServerParameter('HTTP_ORIGIN', 'http://localhost');
    }

    public function testVisitorCanSendAMessage(): void
    {
        $this->client->request('GET', '/en/contact');
        $this->assertResponseIsSuccessful();

        $this->client->submitForm('contact-submit', [
            'contact[name]' => 'Yasmine Haddad',
            'contact[email]' => 'yasmine@example.com',
            'contact[subject]' => 'new_dataset',
            'contact[message]' => 'Could you add the list of postal codes for each commune?',
        ]);

        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertNotNull($email);
        $this->assertEmailAddressContains($email, 'to', 'contact@example.com');
        $this->assertEmailAddressContains($email, 'reply-to', 'yasmine@example.com');
        $this->assertEmailSubjectContains($email, 'Proposer un nouveau jeu de données');
        $this->assertEmailHtmlBodyContains($email, 'postal codes for each commune');
        $this->assertEmailHtmlBodyContains($email, 'Visiteur sans compte');

        $messages = $this->findMessages();
        $this->assertCount(1, $messages);
        $this->assertSame('yasmine@example.com', $messages[0]->getEmail());
        $this->assertSame('en', $messages[0]->getLocale());
        $this->assertFalse($messages[0]->isRead());
        $this->assertNull($messages[0]->getReadAt());

        $this->assertResponseRedirects('/en/contact');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'your message has been sent');
    }

    public function testEachAdministratorIsToldAboutANewMessage(): void
    {
        UserFactory::new()->admin()->create(['email' => 'admin@example.com', 'locale' => 'fr']);
        $this->client->request('GET', '/en/contact');

        $this->client->submitForm('contact-submit', [
            'contact[name]' => 'Yasmine Haddad',
            'contact[email]' => 'yasmine@example.com',
            'contact[subject]' => 'new_dataset',
            'contact[message]' => 'Could you add the list of postal codes for each commune?',
        ]);

        // The message to the contact address, then one email to the administrator.
        $this->assertEmailCount(2);
        $email = $this->getMailerMessage(1);
        $this->assertNotNull($email);
        $this->assertEmailAddressContains($email, 'to', 'admin@example.com');
        $this->assertEmailAddressContains($email, 'reply-to', 'yasmine@example.com');
        $this->assertEmailSubjectContains($email, 'Nouveau message de contact : Yasmine Haddad');
        $this->assertEmailHtmlBodyContains($email, 'postal codes for each commune');
        $this->assertEmailHtmlBodyContains($email, static::getContainer()->get(UrlGeneratorInterface::class)->generate('admin_contact_message_detail', ['entityId' => $this->findMessages()[0]->getId()], UrlGeneratorInterface::ABSOLUTE_URL));
    }

    public function testInvalidMessageIsNotSent(): void
    {
        $this->client->request('GET', '/fr/contact');

        $this->client->submitForm('contact-submit', [
            'contact[name]' => 'Yasmine Haddad',
            'contact[email]' => 'not-an-email',
            'contact[subject]' => 'other',
            'contact[message]' => 'Trop court',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertEmailCount(0);
        $this->assertSelectorTextContains('.has-error .field-errors', "Cette adresse e-mail n'est pas valide.");
    }

    public function testMessageFromABotIsNotSent(): void
    {
        $this->client->request('GET', '/fr/contact');

        $this->client->submitForm('contact-submit', [
            'contact[name]' => 'Bot',
            'contact[email]' => 'bot@example.com',
            'contact[subject]' => 'other',
            'contact[message]' => 'Buy cheap products on our website today, best prices.',
            'contact[website]' => 'https://spam.example.com',
        ]);

        $this->assertEmailCount(0);
        $this->assertCount(0, $this->findMessages());
        $this->assertResponseRedirects('/fr/contact');
    }

    /**
     * @return list<ContactMessage>
     */
    private function findMessages(): array
    {
        return static::getContainer()->get(EntityManagerInterface::class)->getRepository(ContactMessage::class)->findAll();
    }

    public function testFormIsFilledInForAMember(): void
    {
        $user = UserFactory::createOne([
            'email' => 'membre@example.com',
            'firstName' => 'Amine',
            'lastName' => 'Benali',
        ]);
        $this->client->loginUser($user);

        $this->client->request('GET', '/fr/contact');

        $this->assertInputValueSame('contact[name]', 'Amine Benali');
        $this->assertInputValueSame('contact[email]', 'membre@example.com');
    }
}
