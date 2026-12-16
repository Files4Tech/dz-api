<?php

namespace App\Service\Newsletter;

use App\Entity\Newsletter\Newsletter;
use App\Entity\Newsletter\NewsletterSubscriber;
use App\Repository\Newsletter\NewsletterSubscriberRepository;
use App\Service\Analytics\SentEmailRecorder;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Sends the emails of the newsletter: the confirmation of a subscription, the link to
 * unsubscribe, and the newsletters themselves. Each email is written in the language
 * of the subscriber.
 */
final readonly class NewsletterMailer
{
    public function __construct(
        private MailerInterface $mailer,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urlGenerator,
        private NewsletterSubscriberRepository $subscriberRepository,
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
        private LoggerInterface $logger,
        private SentEmailRecorder $sentEmailRecorder,
        #[Autowire(env: 'CONTACT_EMAIL')]
        private string $senderEmail,
        #[Autowire(env: 'MARQUE')]
        private string $brand,
    ) {
    }

    public function sendConfirmation(NewsletterSubscriber $subscriber): void
    {
        $this->mailer->send($this->createEmail($subscriber, 'newsletter.email.confirm.subject', 'newsletter/email/confirm.html.twig', [
            'confirm_url' => $this->url('app_newsletter_confirm', $subscriber),
            'unsubscribe_url' => $this->url('app_newsletter_unsubscribe', $subscriber),
        ]));
    }

    public function sendUnsubscribeLink(NewsletterSubscriber $subscriber): void
    {
        $this->mailer->send($this->createEmail($subscriber, 'newsletter.email.unsubscribe_link.subject', 'newsletter/email/unsubscribe_link.html.twig', [
            'unsubscribe_url' => $this->url('app_newsletter_unsubscribe', $subscriber),
        ]));
    }

    /**
     * Sends the newsletter to each active subscriber of its language, and returns the number of emails sent.
     */
    public function sendNewsletter(Newsletter $newsletter): int
    {
        // The back office shows one sent email, with every subscriber as a recipient.
        $count = $this->sentEmailRecorder->recordAsOne(function () use ($newsletter): int {
            $count = 0;
            foreach ($this->subscriberRepository->findActive($newsletter->getLocale()) as $subscriber) {
                try {
                    $this->mailer->send($this->createNewsletterEmail($newsletter, $subscriber));
                    ++$count;
                } catch (\Throwable $exception) {
                    // One wrong address must not stop the newsletter for the others.
                    $this->logger->error('The newsletter could not be sent to a subscriber: {message}', ['message' => $exception->getMessage(), 'subscriber' => $subscriber->getId()]);
                }
                // The subscribers are read one by one: the memory stays low with a long list.
                $this->entityManager->detach($subscriber);
            }

            return $count;
        });

        $newsletter->markAsSent($this->clock->now(), $count);
        $this->entityManager->flush();

        return $count;
    }

    /**
     * Sends the newsletter to one address only, to check it before the real sending.
     * The unsubscribe link of this email leads to the "invalid link" page.
     */
    public function sendTest(Newsletter $newsletter, string $email, string $locale): void
    {
        $subscriber = (new NewsletterSubscriber())->setEmail($email)->setLocale($newsletter->getLocale() ?? $locale);
        $this->mailer->send($this->createNewsletterEmail($newsletter, $subscriber)->subject('[Test] '.$newsletter->getSubject()));
    }

    private function createNewsletterEmail(Newsletter $newsletter, NewsletterSubscriber $subscriber): TemplatedEmail
    {
        $unsubscribeUrl = $this->url('app_newsletter_unsubscribe', $subscriber);
        $email = $this->createEmail($subscriber, (string) $newsletter->getSubject(), 'newsletter/email/newsletter.html.twig', [
            'newsletter' => $newsletter,
            'unsubscribe_url' => $unsubscribeUrl,
        ], false);
        // The "Unsubscribe" button of Gmail, Outlook and Yahoo (RFC 8058).
        $email->getHeaders()
            ->addTextHeader('List-Unsubscribe', '<'.$unsubscribeUrl.'>')
            ->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');

        return $email;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function createEmail(NewsletterSubscriber $subscriber, string $subject, string $template, array $context, bool $translateSubject = true): TemplatedEmail
    {
        $locale = $subscriber->getLocale();

        return (new TemplatedEmail())
            ->from(new Address($this->senderEmail, $this->brand))
            ->to((string) $subscriber->getEmail())
            ->subject($translateSubject ? $this->translator->trans($subject, locale: $locale) : $subject)
            ->locale($locale)
            ->htmlTemplate($template)
            ->context($context + ['locale' => $locale, 'subject' => $subject]);
    }

    private function url(string $route, NewsletterSubscriber $subscriber): string
    {
        return $this->urlGenerator->generate($route, [
            '_locale' => $subscriber->getLocale(),
            'token' => $subscriber->getToken(),
        ], UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
