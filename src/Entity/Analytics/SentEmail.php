<?php

namespace App\Entity\Analytics;

use App\Entity\BaseEntity;
use App\Repository\Analytics\SentEmailRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A copy of an email of the site, as it was sent. App\Service\Analytics\SentEmailRecorder
 * records it with SQL queries, so this class has no setters. A newsletter is one copy, with
 * one recipient per subscriber.
 */
#[ORM\Entity(repositoryClass: SentEmailRepository::class)]
#[ORM\Index(columns: ['sent_at'])]
class SentEmail extends BaseEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $sentAt;

    /** RFC 5322 allows 998 characters on a line. */
    #[ORM\Column(length: 998)]
    private string $subject = '';

    #[ORM\Column(length: 255)]
    private string $fromEmail = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fromName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $replyTo = null;

    /** The Twig template, for example "registration/email/confirm.html.twig". It tells the kind of email. */
    #[ORM\Column(length: 150, nullable: true)]
    private ?string $template = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $htmlBody = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $textBody = null;

    /** True when the mail server refused the email for at least one recipient. */
    #[ORM\Column]
    private bool $failed = false;

    /** @var Collection<int, SentEmailRecipient> */
    #[ORM\OneToMany(targetEntity: SentEmailRecipient::class, mappedBy: 'sentEmail')]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $recipients;

    public function __construct()
    {
        parent::__construct();
        $this->sentAt = new \DateTimeImmutable();
        $this->recipients = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSentAt(): \DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getFromEmail(): string
    {
        return $this->fromEmail;
    }

    public function getFromName(): ?string
    {
        return $this->fromName;
    }

    public function getReplyTo(): ?string
    {
        return $this->replyTo;
    }

    public function getTemplate(): ?string
    {
        return $this->template;
    }

    public function getHtmlBody(): ?string
    {
        return $this->htmlBody;
    }

    public function getTextBody(): ?string
    {
        return $this->textBody;
    }

    public function isFailed(): bool
    {
        return $this->failed;
    }

    /**
     * @return Collection<int, SentEmailRecipient>
     */
    public function getRecipients(): Collection
    {
        return $this->recipients;
    }

    /**
     * The first addresses, then the number of the others: "a@example.com, b@example.com (+12)".
     */
    public function getRecipientsSummary(int $limit = 2): string
    {
        $emails = $this->recipients->map(static fn (SentEmailRecipient $recipient): string => $recipient->getEmail())->getValues();
        $summary = implode(', ', \array_slice($emails, 0, $limit));

        return \count($emails) > $limit ? \sprintf('%s (+%d)', $summary, \count($emails) - $limit) : $summary;
    }

    public function __toString(): string
    {
        return $this->subject;
    }
}
