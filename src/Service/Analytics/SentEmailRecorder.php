<?php

namespace App\Service\Analytics;

use App\Enum\Analytics\EmailStatus;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\Event\FailedMessageEvent;
use Symfony\Component\Mailer\Event\SentMessageEvent;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\RawMessage;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Keeps a copy of each email of the site, sent or refused by the mail server, wherever the
 * code sends it. The administrators read the copies in the back office (Sent emails).
 *
 * Only the TemplatedEmail objects are recorded. The alerts of Monolog are plain Email objects:
 * they stay out, so that an error here cannot send an alert that is recorded again.
 *
 * The rows are written with SQL queries, outside the Doctrine unit of work: a flush here would
 * also save the entities that the request has not finished to change.
 */
final class SentEmailRecorder implements ResetInterface
{
    private bool $grouping = false;
    private ?int $groupId = null;

    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Records the emails sent by $send as one copy, with all their recipients: the
     * newsletter is the same email for each subscriber. The copy keeps the body of the first email.
     *
     * @template T
     *
     * @param callable(): T $send
     *
     * @return T
     */
    public function recordAsOne(callable $send): mixed
    {
        $this->grouping = true;
        try {
            return $send();
        } finally {
            $this->reset();
        }
    }

    #[AsEventListener]
    public function onSent(SentMessageEvent $event): void
    {
        $this->record($event->getMessage()->getOriginalMessage(), EmailStatus::Sent, null);
    }

    #[AsEventListener]
    public function onFailed(FailedMessageEvent $event): void
    {
        $this->record($event->getMessage(), EmailStatus::Failed, $event->getError()->getMessage());
    }

    public function reset(): void
    {
        $this->grouping = false;
        $this->groupId = null;
    }

    private function record(RawMessage $email, EmailStatus $status, ?string $error): void
    {
        if (!$email instanceof TemplatedEmail) {
            return;
        }

        // The email is already sent or refused: a problem here must not change the result for the visitor.
        try {
            $id = $this->groupId ?? $this->insertEmail($email);
            if ($this->grouping) {
                $this->groupId = $id;
            }
            if (EmailStatus::Failed === $status) {
                $this->connection->update('sent_email', ['failed' => 1], ['id' => $id]);
            }

            foreach (['to' => $email->getTo(), 'cc' => $email->getCc(), 'bcc' => $email->getBcc()] as $type => $addresses) {
                foreach ($addresses as $address) {
                    $this->insertRecipient($id, $address, $type, $status, $error);
                }
            }
        } catch (\Throwable $exception) {
            $this->logger->error('The copy of a sent email could not be recorded: {message}', ['message' => $exception->getMessage(), 'exception' => $exception]);
        }
    }

    private function insertEmail(TemplatedEmail $email): int
    {
        $from = $email->getFrom()[0] ?? null;
        $now = $this->clock->now()->format('Y-m-d H:i:s');
        $this->connection->insert('sent_email', [
            'sent_at' => $now,
            'created_at' => $now,
            'subject' => mb_substr((string) $email->getSubject(), 0, 998),
            'from_email' => $from?->getAddress() ?? '',
            'from_name' => $from?->getName() ?: null,
            'reply_to' => ($email->getReplyTo()[0] ?? null)?->toString(),
            'template' => $email->getHtmlTemplate() ?? $email->getTextTemplate(),
            'html_body' => $this->bodyToString($email->getHtmlBody()),
            'text_body' => $this->bodyToString($email->getTextBody()),
            'failed' => 0,
        ]);

        return (int) $this->connection->lastInsertId();
    }

    private function insertRecipient(int $emailId, Address $address, string $type, EmailStatus $status, ?string $error): void
    {
        $this->connection->insert('sent_email_recipient', [
            'sent_email_id' => $emailId,
            'email' => $address->getAddress(),
            'name' => $address->getName() ?: null,
            'type' => $type,
            'status' => $status->value,
            'error' => $error,
        ]);
    }

    /**
     * @param resource|string|null $body
     */
    private function bodyToString(mixed $body): ?string
    {
        if (!\is_resource($body)) {
            return $body;
        }

        $content = stream_get_contents($body);
        rewind($body);

        return false === $content ? null : $content;
    }
}
