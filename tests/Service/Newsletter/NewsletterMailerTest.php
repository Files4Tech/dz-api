<?php

namespace App\Tests\Service\Newsletter;

use App\Entity\Newsletter\Newsletter;
use App\Entity\Newsletter\NewsletterSubscriber;
use App\Service\Newsletter\NewsletterMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Test\MailerAssertionsTrait;
use Zenstruck\Foundry\Test\ResetDatabase;

final class NewsletterMailerTest extends KernelTestCase
{
    use MailerAssertionsTrait;
    use ResetDatabase;

    public function testNewsletterGoesToTheActiveSubscribersOfItsLanguage(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $now = new \DateTimeImmutable();

        $active = (new NewsletterSubscriber())->setEmail('active@example.com')->setLocale('fr');
        $active->confirm($now);
        $pending = (new NewsletterSubscriber())->setEmail('pending@example.com')->setLocale('fr');
        $gone = (new NewsletterSubscriber())->setEmail('gone@example.com')->setLocale('fr');
        $gone->confirm($now);
        $gone->unsubscribe($now);
        $english = (new NewsletterSubscriber())->setEmail('english@example.com')->setLocale('en');
        $english->confirm($now);
        $newsletter = (new Newsletter())
            ->setSubject('Nouvelle API : les communes')
            ->setContent("Bonjour,\n\nLa documentation : https://dzapi.dz/fr/docs/wilayas.\n\n<b>Merci</b>")
            ->setLocale('fr');
        foreach ([$active, $pending, $gone, $english, $newsletter] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();

        $count = static::getContainer()->get(NewsletterMailer::class)->sendNewsletter($newsletter);

        $this->assertSame(1, $count);
        $this->assertTrue($newsletter->isSent());
        $this->assertSame(1, $newsletter->getRecipientCount());
        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertEmailAddressContains($email, 'To', 'active@example.com');
        $this->assertEmailHeaderSame($email, 'List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        $this->assertEmailHtmlBodyContains($email, '/fr/newsletter/unsubscribe/'.$active->getToken());
        $this->assertEmailHtmlBodyContains($email, '<a href="https://dzapi.dz/fr/docs/wilayas"');
        // The text of the administrator is escaped.
        $this->assertEmailHtmlBodyContains($email, '&lt;b&gt;Merci&lt;/b&gt;');
    }
}
