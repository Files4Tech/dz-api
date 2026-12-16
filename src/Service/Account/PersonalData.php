<?php

namespace App\Service\Account;

use App\Entity\Account\User;
use App\Entity\Account\UserLogin;
use App\Entity\Analytics\ApiCall;
use App\Entity\Analytics\PageVisit;
use App\Entity\Contact\ContactMessage;
use App\Entity\Newsletter\NewsletterSubscriber;
use App\Repository\Analytics\SentEmailRepository;
use App\Repository\Api\ApiTokenRepository;
use App\Repository\Newsletter\NewsletterSubscriberRepository;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The personal data of a member: the copy that the member downloads, and the deletion of
 * the account. The privacy policy (templates/legal/privacy/) describes both: change them together.
 */
final readonly class PersonalData
{
    /** Name in the export => entity, field of the member, exported fields. */
    private const TRACES = [
        'logins' => [UserLogin::class, 'user', ['loggedInAt', 'successful', 'ipAddress', 'userAgent', 'country', 'city', 'fai']],
        'page_visits' => [PageVisit::class, 'member', ['visitedAt', 'page', 'download', 'ipAddress', 'device', 'browser', 'operatingSystem', 'userAgent', 'referrer', 'country', 'city', 'fai']],
        'api_calls' => [ApiCall::class, 'member', ['calledAt', 'service', 'method', 'path', 'statusCode', 'duration', 'ipAddress', 'userAgent', 'country', 'city', 'fai']],
        'contact_messages' => [ContactMessage::class, 'member', ['createdAt', 'name', 'email', 'subject', 'message', 'locale']],
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ApiTokenRepository $tokens,
        private NewsletterSubscriberRepository $subscribers,
        private SentEmailRepository $sentEmails,
    ) {
    }

    /**
     * The traces are generators: a member can have thousands of API calls.
     *
     * @return array<string, mixed>
     */
    public function export(User $user): array
    {
        $subscriber = $this->findSubscriber($user);
        $data = [
            'account' => [
                'email' => $user->getEmail(),
                'pendingEmail' => $user->getPendingEmail(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'gender' => $user->getGender()?->value,
                'locale' => $user->getLocale(),
                'createdAt' => $user->getCreatedAt()->format(\DATE_ATOM),
                'verifiedAt' => $user->getVerifiedAt()?->format(\DATE_ATOM),
                'twoFactorAuthentication' => $user->isTotpAuthenticationEnabled(),
            ],
            'newsletter' => null === $subscriber ? null : [
                'email' => $subscriber->getEmail(),
                'locale' => $subscriber->getLocale(),
                'createdAt' => $subscriber->getCreatedAt()->format(\DATE_ATOM),
                'confirmedAt' => $subscriber->getConfirmedAt()?->format(\DATE_ATOM),
                'unsubscribedAt' => $subscriber->getUnsubscribedAt()?->format(\DATE_ATOM),
                'ipAddress' => $subscriber->getIpAddress(),
            ],
            'api_tokens' => [],
        ];
        foreach ($this->tokens->findByUserIndexedByService($user) as $service => $token) {
            $data['api_tokens'][] = [
                'service' => $service,
                'start' => $token->getHint(),
                'createdAt' => $token->getCreatedAt()->format(\DATE_ATOM),
                'lastUsedAt' => $token->getLastUsedAt()?->format(\DATE_ATOM),
                'suspendedAt' => $token->getSuspendedAt()?->format(\DATE_ATOM),
                'revokedAt' => $token->getRevokedAt()?->format(\DATE_ATOM),
            ];
        }
        foreach (self::TRACES as $name => [$class, $memberField, $fields]) {
            $data[$name] = $this->iterateTraces($class, $memberField, $fields, $user);
        }

        return $data;
    }

    /**
     * Deletes the account, its tokens, its logins (ON DELETE CASCADE) and the newsletter
     * subscription of the address. The visits, the API calls and the messages lose their
     * link with the account (ON DELETE SET NULL), until app:analytics:purge-traces deletes them.
     * The copies of the emails sent to the confirmed address of the account are deleted. The
     * members are not told about these copies: they are not in the export.
     */
    public function delete(User $user): void
    {
        if ($user->isVerified()) {
            $this->sentEmails->deleteForAddress((string) $user->getEmail());
        }
        $subscriber = $this->findSubscriber($user);
        if (null !== $subscriber) {
            $this->entityManager->remove($subscriber);
        }
        $this->entityManager->remove($user);
        $this->entityManager->flush();
    }

    /**
     * Only for a confirmed address: without this, anybody could create an account with the
     * address of another person, then read or delete the subscription of this person.
     */
    private function findSubscriber(User $user): ?NewsletterSubscriber
    {
        return $user->isVerified() ? $this->subscribers->findOneByEmail((string) $user->getEmail()) : null;
    }

    /**
     * @param class-string $class
     * @param list<string> $fields
     *
     * @return \Generator<int, array<string, mixed>>
     */
    private function iterateTraces(string $class, string $memberField, array $fields, User $user): \Generator
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select(...array_map(static fn (string $field): string => 'trace.'.$field, $fields))
            ->from($class, 'trace')
            ->where(\sprintf('trace.%s = :user', $memberField))
            ->orderBy('trace.id')
            ->setParameter('user', $user)
            ->getQuery()
            ->toIterable([], AbstractQuery::HYDRATE_ARRAY);

        foreach ($rows as $row) {
            yield array_map(static fn (mixed $value): mixed => $value instanceof \DateTimeInterface ? $value->format(\DATE_ATOM) : $value, $row);
        }
    }
}
