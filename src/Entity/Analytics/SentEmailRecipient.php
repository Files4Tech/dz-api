<?php

namespace App\Entity\Analytics;

use App\Enum\Analytics\EmailStatus;
use App\Repository\Analytics\SentEmailRecipientRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One address of a SentEmail ("to", "cc" or "bcc"), with the result of the sending.
 */
#[ORM\Entity(repositoryClass: SentEmailRecipientRepository::class)]
#[ORM\Index(columns: ['email'])]
class SentEmailRecipient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'recipients')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private SentEmail $sentEmail;

    #[ORM\Column(length: 255)]
    private string $email = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $name = null;

    /** "to", "cc" or "bcc". */
    #[ORM\Column(length: 3)]
    private string $type = 'to';

    #[ORM\Column(length: 10)]
    private EmailStatus $status = EmailStatus::Sent;

    /** The message of the mail server when it refused the email. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $error = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSentEmail(): SentEmail
    {
        return $this->sentEmail;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getStatus(): EmailStatus
    {
        return $this->status;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function __toString(): string
    {
        return $this->email;
    }
}
