<?php

namespace App\Service\Admin;

use App\Entity\Account\User;
use App\Entity\Contact\ContactMessage;
use App\Repository\Account\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Tells the administrators by email about a new account or a new message of the contact form.
 *
 * Each administrator gets an email in the language of their account, so that the addresses
 * of the other administrators stay hidden. An email that cannot be sent is logged: it must not
 * stop the registration or the contact form.
 */
final readonly class AdminNotifier
{
    public function __construct(
        private UserRepository $userRepository,
        private MailerInterface $mailer,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urlGenerator,
        private LoggerInterface $logger,
        #[Autowire(env: 'CONTACT_EMAIL')]
        private string $senderEmail,
        #[Autowire(env: 'MARQUE')]
        private string $brand,
    ) {
    }

    public function notifyNewUser(User $user): void
    {
        $url = $this->urlGenerator->generate('admin_user_detail', ['entityId' => $user->getId()], UrlGeneratorInterface::ABSOLUTE_URL);

        foreach ($this->userRepository->findAdmins() as $admin) {
            $locale = $admin->getLocale();
            $this->send($admin, $this->translator->trans('admin.notification.new_user.subject', ['%email%' => $user->getEmail()], locale: $locale), 'admin/email/new_user.html.twig', [
                'new_user' => $user,
                'url' => $url,
            ]);
        }
    }

    public function notifyNewContactMessage(ContactMessage $message): void
    {
        $url = $this->urlGenerator->generate('admin_contact_message_detail', ['entityId' => $message->getId()], UrlGeneratorInterface::ABSOLUTE_URL);

        foreach ($this->userRepository->findAdmins() as $admin) {
            $locale = $admin->getLocale();
            $this->send($admin, $this->translator->trans('admin.notification.new_contact.subject', ['%name%' => $message->getName()], locale: $locale), 'admin/email/new_contact_message.html.twig', [
                'message' => $message,
                'subject_label' => $this->translator->trans('contact.subjects.'.$message->getSubject()?->value, locale: $locale),
                'url' => $url,
            ], new Address((string) $message->getEmail(), (string) $message->getName()));
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private function send(User $admin, string $subject, string $template, array $context, ?Address $replyTo = null): void
    {
        $locale = $admin->getLocale();
        $email = (new TemplatedEmail())
            ->from(new Address($this->senderEmail, $this->brand))
            ->to((string) $admin->getEmail())
            ->subject($subject)
            ->locale($locale)
            ->htmlTemplate($template)
            ->context($context + ['admin' => $admin, 'locale' => $locale, 'subject' => $subject]);
        if (null !== $replyTo) {
            $email->replyTo($replyTo);
        }

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('An email to an administrator could not be sent: {message}', ['message' => $exception->getMessage(), 'exception' => $exception]);
        }
    }
}
