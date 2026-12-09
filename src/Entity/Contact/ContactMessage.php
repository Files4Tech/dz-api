<?php

namespace App\Entity\Contact;

use App\Entity\Account\User;
use App\Entity\BaseEntity;
use App\Enum\Contact\ContactSubject;
use App\Repository\Contact\ContactMessageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A message sent with the contact form. The team reads it in the back office.
 */
#[ORM\Entity(repositoryClass: ContactMessageRepository::class)]
#[ORM\Index(columns: ['is_read'])]
class ContactMessage extends BaseEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'contact.name.not_blank')]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'contact.email.not_blank')]
    #[Assert\Email(message: 'contact.email.invalid')]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    #[ORM\Column(enumType: ContactSubject::class)]
    #[Assert\NotNull(message: 'contact.subject.not_blank')]
    private ?ContactSubject $subject = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'contact.message.not_blank')]
    #[Assert\Length(min: 20, max: 5000, minMessage: 'contact.message.too_short', maxMessage: 'contact.message.too_long')]
    private ?string $message = null;

    /** Language of the page where the visitor wrote the message. */
    #[ORM\Column(length: 5)]
    private string $locale = 'fr';

    /** The account of the sender, if the sender was logged in. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $member = null;

    #[ORM\Column]
    private bool $isRead = false;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $readAt = null;

    public function __toString(): string
    {
        return \sprintf('%s <%s>', $this->name, $this->email);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getSubject(): ?ContactSubject
    {
        return $this->subject;
    }

    public function setSubject(?ContactSubject $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): static
    {
        $this->message = $message;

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

    public function getMember(): ?User
    {
        return $this->member;
    }

    public function setMember(?User $member): static
    {
        $this->member = $member;

        return $this;
    }

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function getReadAt(): ?\DateTimeImmutable
    {
        return $this->readAt;
    }

    public function markAsRead(\DateTimeImmutable $readAt): static
    {
        if (!$this->isRead) {
            $this->isRead = true;
            $this->readAt = $readAt;
        }

        return $this;
    }

    public function markAsUnread(): static
    {
        $this->isRead = false;
        $this->readAt = null;

        return $this;
    }
}
