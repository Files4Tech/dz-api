<?php

namespace App\Tests\Service\Analytics;

use App\Entity\Analytics\SentEmail;
use App\Enum\Analytics\EmailStatus;
use App\Repository\Analytics\SentEmailRepository;
use App\Service\Analytics\SentEmailRecorder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Mailer\Event\FailedMessageEvent;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class SentEmailRecorderTest extends KernelTestCase
{
    use ResetDatabase;

    public function testEachEmailOfTheSiteIsCopiedAsItWasSent(): void
    {
        self::bootKernel();

        static::getContainer()->get(MailerInterface::class)->send((new TemplatedEmail())
            ->from('DZ API <contact@example.com>')
            ->to('Membre <membre@example.com>')
            ->cc('copie@example.com')
            ->replyTo('reponse@example.com')
            ->subject('Bienvenue')
            ->html('<p>Bonjour</p>')
            ->text('Bonjour'));

        $emails = $this->findSentEmails();
        $this->assertCount(1, $emails);
        $email = $emails[0];
        $this->assertSame('Bienvenue', $email->getSubject());
        $this->assertSame('contact@example.com', $email->getFromEmail());
        $this->assertSame('DZ API', $email->getFromName());
        $this->assertSame('reponse@example.com', $email->getReplyTo());
        $this->assertSame('<p>Bonjour</p>', $email->getHtmlBody());
        $this->assertSame('Bonjour', $email->getTextBody());
        $this->assertFalse($email->isFailed());
        $this->assertSame('membre@example.com, copie@example.com', $email->getRecipientsSummary());
        $this->assertSame(['to', 'cc'], $email->getRecipients()->map(static fn ($recipient): string => $recipient->getType())->getValues());
        $this->assertSame('Membre', $email->getRecipients()->first()->getName());
    }

    public function testTheAlertsOfMonologAreNotCopied(): void
    {
        self::bootKernel();

        static::getContainer()->get(MailerInterface::class)->send((new Email())
            ->from('contact@example.com')
            ->to('alerte@example.com')
            ->subject('[DZ API] Erreur')
            ->text('Trace'));

        $this->assertCount(0, $this->findSentEmails());
    }

    public function testTheEmailsOfANewsletterAreOneCopy(): void
    {
        self::bootKernel();
        $mailer = static::getContainer()->get(MailerInterface::class);

        static::getContainer()->get(SentEmailRecorder::class)->recordAsOne(static function () use ($mailer): void {
            foreach (['a@example.com', 'b@example.com', 'c@example.com'] as $address) {
                $mailer->send((new TemplatedEmail())->from('contact@example.com')->to($address)->subject('Newsletter')->html('<p>'.$address.'</p>'));
            }
        });
        $mailer->send((new TemplatedEmail())->from('contact@example.com')->to('d@example.com')->subject('Autre')->html('<p>Autre</p>'));

        $emails = $this->findSentEmails();
        $this->assertCount(2, $emails);
        $this->assertSame('a@example.com, b@example.com (+1)', $emails[0]->getRecipientsSummary());
        $this->assertSame('<p>a@example.com</p>', $emails[0]->getHtmlBody());
        $this->assertSame('d@example.com', $emails[1]->getRecipientsSummary());
    }

    public function testAnEmailRefusedByTheServerIsCopiedWithTheError(): void
    {
        self::bootKernel();
        $email = (new TemplatedEmail())->from('contact@example.com')->to('inconnu@example.com')->subject('Confirmez')->html('<p>Lien</p>');

        static::getContainer()->get(EventDispatcherInterface::class)->dispatch(new FailedMessageEvent($email, new \RuntimeException('550 Mailbox unavailable')));

        $copy = $this->findSentEmails()[0];
        $this->assertTrue($copy->isFailed());
        $recipient = $copy->getRecipients()->first();
        $this->assertSame(EmailStatus::Failed, $recipient->getStatus());
        $this->assertSame('550 Mailbox unavailable', $recipient->getError());
        $this->assertSame(1, static::getContainer()->get(SentEmailRepository::class)->countFailedSince(new \DateTimeImmutable('-7 days')));
    }

    /**
     * @return list<SentEmail>
     */
    private function findSentEmails(): array
    {
        static::getContainer()->get(EntityManagerInterface::class)->clear();

        return static::getContainer()->get(SentEmailRepository::class)->findBy([], ['id' => 'ASC']);
    }
}
