<?php

namespace App\Entity\Account;

use App\Entity\BaseEntity;
use App\Enum\Account\Gender;
use App\Repository\Account\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Scheb\TwoFactorBundle\Model\BackupCodeInterface;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfiguration;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfigurationInterface;
use Scheb\TwoFactorBundle\Model\Totp\TwoFactorInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[UniqueEntity('email', message: 'registration.email_taken')]
class User extends BaseEntity implements UserInterface, PasswordAuthenticatedUserInterface, TwoFactorInterface, BackupCodeInterface
{
    /** The number of digits of a backup code (App\Service\Account\BackupCodes). */
    public const BACKUP_CODE_LENGTH = 12;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    private ?string $email = null;

    /**
     * @var list<string>
     */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private ?string $firstName = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private ?string $lastName = null;

    #[ORM\Column(enumType: Gender::class, nullable: true)]
    private ?Gender $gender = null;

    /**
     * When the member clicked the link of the confirmation email. A member without
     * this date can log in, but cannot create API tokens.
     */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $verifiedAt = null;

    /**
     * The language of the registration page: the emails sent without a request, such as
     * the notice of the deletion of an unconfirmed account, use it.
     */
    #[ORM\Column(length: 2, options: ['default' => 'fr'])]
    private string $locale = 'fr';

    /**
     * The new address that the member asked for, until the member clicks the link sent
     * to it. The address of the account and its confirmation date do not change before.
     */
    #[ORM\Column(length: 180, nullable: true)]
    private ?string $pendingEmail = null;

    /**
     * The secret of the two-factor authentication (TOTP), or null when it is off. In the
     * database, App\EventListener\TotpSecretEncryptionListener encrypts it with APP_STORAGE_KEY.
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $totpSecret = null;

    /**
     * The hashes of the backup codes that were not used yet.
     *
     * @var list<string>|null
     */
    #[ORM\Column(nullable: true)]
    private ?array $backupCodes = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Temporary, sensitive data that should not be persisted.
     */
    public function eraseCredentials(): void
    {
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getGender(): ?Gender
    {
        return $this->gender;
    }

    public function setGender(?Gender $gender): static
    {
        $this->gender = $gender;

        return $this;
    }

    public function getVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->verifiedAt;
    }

    public function isVerified(): bool
    {
        return null !== $this->verifiedAt;
    }

    public function markAsVerified(\DateTimeImmutable $now): static
    {
        $this->verifiedAt ??= $now;

        return $this;
    }

    public function setVerifiedAt(?\DateTimeImmutable $verifiedAt): static
    {
        $this->verifiedAt = $verifiedAt;

        return $this;
    }

    public function getPendingEmail(): ?string
    {
        return $this->pendingEmail;
    }

    public function setPendingEmail(?string $pendingEmail): static
    {
        $this->pendingEmail = $pendingEmail;

        return $this;
    }

    /**
     * Replaces the address of the account with the pending one. Clicking the link sent to
     * the new address proves that the member owns it: the account counts as confirmed.
     */
    public function confirmPendingEmail(\DateTimeImmutable $now): static
    {
        if (null !== $this->pendingEmail) {
            $this->email = $this->pendingEmail;
            $this->pendingEmail = null;
            $this->markAsVerified($now);
        }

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

    public function getTotpSecret(): ?string
    {
        return $this->totpSecret;
    }

    public function setTotpSecret(#[\SensitiveParameter] ?string $totpSecret): static
    {
        $this->totpSecret = $totpSecret;
        if (null === $totpSecret) {
            $this->backupCodes = null;
        }

        return $this;
    }

    /**
     * @param list<string> $hashes
     */
    public function setBackupCodes(array $hashes): static
    {
        $this->backupCodes = $hashes;

        return $this;
    }

    public function countBackupCodes(): int
    {
        return \count($this->backupCodes ?? []);
    }

    public function isBackupCode(#[\SensitiveParameter] string $code): bool
    {
        return null !== $this->findBackupCode($code);
    }

    public function invalidateBackupCode(#[\SensitiveParameter] string $code): void
    {
        $index = $this->findBackupCode($code);
        if (null !== $index) {
            unset($this->backupCodes[$index]);
            $this->backupCodes = array_values($this->backupCodes);
        }
    }

    private function findBackupCode(#[\SensitiveParameter] string $code): ?int
    {
        $digits = preg_replace('/[\s-]+/', '', $code);
        // A code of the app has 6 digits: no slow password_verify() for it.
        if (self::BACKUP_CODE_LENGTH !== \strlen((string) $digits)) {
            return null;
        }

        return array_find_key($this->backupCodes ?? [], static fn (string $hash): bool => password_verify((string) $digits, $hash));
    }

    public function isTotpAuthenticationEnabled(): bool
    {
        return null !== $this->totpSecret;
    }

    public function getTotpAuthenticationUsername(): string
    {
        return (string) $this->email;
    }

    /**
     * 6 digits every 30 seconds with SHA-1: the settings that every authenticator app reads.
     */
    public function getTotpAuthenticationConfiguration(): ?TotpConfigurationInterface
    {
        return null === $this->totpSecret ? null : new TotpConfiguration($this->totpSecret, TotpConfiguration::ALGORITHM_SHA1, 30, 6);
    }

    /**
     * The session keeps the user without the TOTP secret and the backup codes. The user provider reloads the
     * user from the database on each request.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        unset($data["\0".self::class."\0totpSecret"], $data["\0".self::class."\0backupCodes"]);

        return $data;
    }

    public function __toString(): string
    {
        return (string) $this->email;
    }
}
