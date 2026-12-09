<?php

namespace App\Entity\Newsletter;

use App\Entity\BaseEntity;
use App\Repository\Newsletter\NewsletterRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A newsletter that an administrator writes in the back office, then sends to the
 * confirmed subscribers of one language, or of all the languages.
 */
#[ORM\Entity(repositoryClass: NewsletterRepository::class)]
class Newsletter extends BaseEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    private ?string $subject = null;

    /**
     * Plain text. An empty line starts a new paragraph, and the URLs become links.
     */
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $content = null;

    /**
     * The language of the subscribers who receive the newsletter. Null: all the subscribers.
     */
    #[ORM\Column(length: 2, nullable: true)]
    #[Assert\Choice(['fr', 'en', 'ar'])]
    private ?string $locale = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $sentAt = null;

    #[ORM\Column(nullable: true)]
    private ?int $recipientCount = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function setSubject(?string $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(?string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getSentAt(): ?\DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function getRecipientCount(): ?int
    {
        return $this->recipientCount;
    }

    public function isSent(): bool
    {
        return null !== $this->sentAt;
    }

    public function markAsSent(\DateTimeImmutable $sentAt, int $recipientCount): void
    {
        $this->sentAt = $sentAt;
        $this->recipientCount = $recipientCount;
    }

    public function __toString(): string
    {
        return (string) $this->subject;
    }
}
