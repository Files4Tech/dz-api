<?php

namespace App\Entity\Newsletter;

use App\Entity\BaseEntity;
use App\Repository\Newsletter\NewsletterSubscriberRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * An email address registered with the newsletter form of the home page.
 *
 * The address receives the newsletters only after a click on the page opened by
 * the link of the confirmation email (double opt-in): nobody can subscribe the address of somebody else.
 * The token is in the links of every email: it confirms the subscription and it
 * unsubscribes the address, without a password.
 *
 * The email column is unique, without a UniqueEntity constraint: the form must not tell
 * whether an address is registered. NewsletterController handles a known address.
 */
#[ORM\Entity(repositoryClass: NewsletterSubscriberRepository::class)]
class NewsletterSubscriber extends BaseEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'newsletter.email.not_blank')]
    #[Assert\Email(message: 'newsletter.email.invalid')]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /**
     * The language of the site at the subscription: the emails are written in this language.
     */
    #[ORM\Column(length: 2)]
    private string $locale = 'fr';

    #[ORM\Column(length: 64, unique: true)]
    private string $token;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $confirmedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $unsubscribedAt = null;

    /**
     * The IP address of the subscription, as a proof of consent.
     */
    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ipAddress = null;

    public function __construct()
    {
        parent::__construct();
        $this->token = bin2hex(random_bytes(32));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = null === $email ? null : mb_strtolower(trim($email));

        return $this;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function getConfirmedAt(): ?\DateTimeImmutable
    {
        return $this->confirmedAt;
    }

    public function getUnsubscribedAt(): ?\DateTimeImmutable
    {
        return $this->unsubscribedAt;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): static
    {
        $this->ipAddress = $ipAddress;

        return $this;
    }

    public function isConfirmed(): bool
    {
        return null !== $this->confirmedAt;
    }

    public function isUnsubscribed(): bool
    {
        return null !== $this->unsubscribedAt;
    }

    /**
     * True when the address receives the newsletters.
     */
    public function isActive(): bool
    {
        return $this->isConfirmed() && !$this->isUnsubscribed();
    }

    public function confirm(\DateTimeImmutable $now): void
    {
        $this->confirmedAt ??= $now;
        $this->unsubscribedAt = null;
    }

    public function unsubscribe(\DateTimeImmutable $now): void
    {
        $this->unsubscribedAt ??= $now;
    }

    /**
     * Starts a new subscription for an address that unsubscribed: it must be confirmed again.
     */
    public function subscribeAgain(string $locale, ?string $ipAddress): void
    {
        $this->confirmedAt = null;
        $this->unsubscribedAt = null;
        $this->locale = $locale;
        $this->ipAddress = $ipAddress;
    }

    public function __toString(): string
    {
        return (string) $this->email;
    }
}
