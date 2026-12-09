<?php

namespace App\Tests\Controller\Admin\Contact;

use App\Entity\Contact\ContactMessage;
use App\Enum\Contact\ContactSubject;
use App\Factory\Account\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ContactMessageCrudControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->loginUser(UserFactory::new()->admin()->create());
    }

    public function testMenuShowsTheNumberOfUnreadMessages(): void
    {
        $this->createMessage();
        $this->createMessage();

        $this->client->request('GET', '/admin');

        $this->assertSelectorTextContains('.dz-stats', '2');
        $this->client->clickLink('Messages');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Yasmine Haddad');
    }

    public function testOpeningAMessageMarksItAsRead(): void
    {
        self::mockTime('2026-12-09 10:30:00');
        $message = $this->createMessage();

        $this->client->request('GET', $this->url('admin_contact_message_detail', ['entityId' => $message->getId()]));

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Could you add the list of postal codes');
        $message = $this->reload($message);
        $this->assertTrue($message->isRead());
        $this->assertEquals(new \DateTimeImmutable('2026-12-09 10:30:00'), $message->getReadAt());
    }

    public function testMessageCanBeMarkedAsUnreadThenAsRead(): void
    {
        $message = $this->createMessage()->markAsRead(new \DateTimeImmutable('2026-12-01'));
        static::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->client->request('POST', $this->url('admin_contact_message_mark_as_unread', ['id' => $message->getId()]));

        $this->assertResponseRedirects();
        $message = $this->reload($message);
        $this->assertFalse($message->isRead());
        $this->assertNull($message->getReadAt());

        $this->client->request('POST', $this->url('admin_contact_message_mark_as_read', ['id' => $message->getId()]));

        $this->assertTrue($this->reload($message)->isRead());
    }

    private function createMessage(): ContactMessage
    {
        $message = (new ContactMessage())
            ->setName('Yasmine Haddad')
            ->setEmail('yasmine@example.com')
            ->setSubject(ContactSubject::NewDataset)
            ->setMessage('Could you add the list of postal codes for each commune?');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($message);
        $entityManager->flush();

        return $message;
    }

    private function reload(ContactMessage $message): ContactMessage
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        return $entityManager->find(ContactMessage::class, $message->getId());
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function url(string $route, array $parameters): string
    {
        return static::getContainer()->get(UrlGeneratorInterface::class)->generate($route, $parameters);
    }
}
