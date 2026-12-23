<?php

namespace App\Entity\Api;

use App\Entity\Account\User;
use App\Entity\BaseEntity;
use App\Repository\Api\ApiTokenRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

/**
 * The token of a user for one API service. A user has at most one token per service.
 *
 * Only the SHA-256 hash of the token is stored: the user sees the token once,
 * when it is generated.
 */
#[ORM\Entity(repositoryClass: ApiTokenRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_api_token_user_service', columns: ['user_id', 'service_id'])]
#[UniqueEntity(fields: ['user', 'service'], message: 'api_token.already_exists')]
class ApiToken extends BaseEntity
{
    public const PREFIX = 'dzapi_';

    /**
     * The number of characters of the token kept in clear, to recognize it in a list.
     */
    private const HINT_LENGTH = 12;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ApiService $service;

    #[ORM\Column(length: 64, unique: true)]
    private string $tokenHash;

    #[ORM\Column(length: self::HINT_LENGTH)]
    private string $hint;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastUsedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $revokedAt = null;

    /** Set by the member, who can reactivate the token. A revocation by an administrator wins. */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $suspendedAt = null;

    public function __construct(User $user, ApiService $service, #[\SensitiveParameter] string $plainToken)
    {
        parent::__construct();
        $this->user = $user;
        $this->service = $service;
        $this->replaceToken($plainToken);
    }

    public static function generatePlainToken(): string
    {
        return self::PREFIX.bin2hex(random_bytes(20));
    }

    public static function hash(#[\SensitiveParameter] string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    /**
     * The previous token stops working at once.
     */
    public function replaceToken(#[\SensitiveParameter] string $plainToken): void
    {
        $this->tokenHash = self::hash($plainToken);
        $this->hint = mb_substr($plainToken, 0, self::HINT_LENGTH);
        // A new key works at once: the member replaces a suspended key that leaked.
        $this->suspendedAt = null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getService(): ApiService
    {
        return $this->service;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function getHint(): string
    {
        return $this->hint;
    }

    public function getLastUsedAt(): ?\DateTimeImmutable
    {
        return $this->lastUsedAt;
    }

    public function getRevokedAt(): ?\DateTimeImmutable
    {
        return $this->revokedAt;
    }

    public function isRevoked(): bool
    {
        return null !== $this->revokedAt;
    }

    /**
     * Only an administrator revokes a token. The user cannot replace or delete a revoked token.
     */
    public function revoke(\DateTimeImmutable $revokedAt): void
    {
        $this->revokedAt = $revokedAt;
    }

    public function restore(): void
    {
        $this->revokedAt = null;
    }

    public function getSuspendedAt(): ?\DateTimeImmutable
    {
        return $this->suspendedAt;
    }

    public function isSuspended(): bool
    {
        return null !== $this->suspendedAt;
    }

    /**
     * The member stops the calls with this token for a while, and keeps the same key.
     */
    public function suspend(\DateTimeImmutable $suspendedAt): void
    {
        $this->suspendedAt = $suspendedAt;
    }

    public function resume(): void
    {
        $this->suspendedAt = null;
    }

    /**
     * A token that the API accepts: neither revoked nor suspended.
     */
    public function isUsable(): bool
    {
        return !$this->isRevoked() && !$this->isSuspended();
    }

    public function __toString(): string
    {
        return $this->hint.'…';
    }
}
