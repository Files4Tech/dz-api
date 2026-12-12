<?php

namespace App\Service\Account;

use App\Entity\Account\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Sends the emails about the email address of a member: its confirmation after the
 * registration or after a change, and the notices.
 *
 * The confirmation links are signed with the kernel secret and expire after 24 hours:
 * the database keeps no token. The hash of the address to confirm is part of the link,
 * so a link stops working when this address changes.
 */
final readonly class RegistrationMailer
{
    public const LINK_LIFETIME = 'PT24H';

    public function __construct(
        private MailerInterface $mailer,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urlGenerator,
        private UriSigner $uriSigner,
        #[Autowire(env: 'CONTACT_EMAIL')]
        private string $senderEmail,
        #[Autowire(env: 'MARQUE')]
        private string $brand,
    ) {
    }

    public function sendConfirmation(User $user, string $locale): void
    {
        $this->send((string) $user->getEmail(), $user, $locale, 'registration.email.subject', 'registration/email/confirm.html.twig', [
            'verify_url' => $this->signedUrl('app_register_verify', $user, (string) $user->getEmail(), $locale),
        ]);
    }

    /**
     * Sends the link that confirms the new address to this new address.
     */
    public function sendEmailChangeConfirmation(User $user, string $locale): void
    {
        $newEmail = (string) $user->getPendingEmail();
        $this->send($newEmail, $user, $locale, 'account.email.confirm_email.subject', 'account/email/confirm_change.html.twig', [
            'confirm_url' => $this->signedUrl('app_account_email_confirm', $user, $newEmail, $locale),
        ]);
    }

    /**
     * Tells the old address that the address of the account changed, in case the member did not ask for it.
     */
    public function sendEmailChangedNotice(User $user, string $oldEmail, string $locale): void
    {
        $this->send($oldEmail, $user, $locale, 'account.email.changed_email.subject', 'account/email/changed_notice.html.twig', [
            'contact_url' => $this->urlGenerator->generate('app_contact', ['_locale' => $locale], UrlGeneratorInterface::ABSOLUTE_URL),
        ]);
    }

    /**
     * Tells the member that the account was deleted because the address was not confirmed.
     */
    public function sendDeletionNotice(User $user): void
    {
        $locale = $user->getLocale();
        $this->send((string) $user->getEmail(), $user, $locale, 'registration.deleted_email.subject', 'registration/email/deleted.html.twig', [
            'register_url' => $this->urlGenerator->generate('app_register', ['_locale' => $locale], UrlGeneratorInterface::ABSOLUTE_URL),
        ]);
    }

    public static function hash(string $email): string
    {
        return hash('sha256', mb_strtolower($email));
    }

    private function signedUrl(string $route, User $user, string $email, string $locale): string
    {
        $url = $this->urlGenerator->generate($route, [
            '_locale' => $locale,
            'id' => $user->getId(),
            'hash' => self::hash($email),
        ], UrlGeneratorInterface::ABSOLUTE_URL);

        return $this->uriSigner->sign($url, new \DateInterval(self::LINK_LIFETIME));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function send(string $to, User $user, string $locale, string $subject, string $template, array $context): void
    {
        $this->mailer->send((new TemplatedEmail())
            ->from(new Address($this->senderEmail, $this->brand))
            ->to($to)
            ->subject($this->translator->trans($subject, locale: $locale))
            ->locale($locale)
            ->htmlTemplate($template)
            ->context($context + ['user' => $user, 'locale' => $locale, 'subject' => $subject]));
    }
}
