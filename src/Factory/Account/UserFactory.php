<?php

namespace App\Factory\Account;

use App\Entity\Account\User;
use App\Enum\Account\Gender;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    public const DEFAULT_PASSWORD = 'password';

    /**
     * A known TOTP secret, for the tests and the dev data: add it to an authenticator app
     * to get the codes in dev. Never use it in production.
     */
    public const TOTP_SECRET = 'JBSWY3DPEHPK3PXP';

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public static function class(): string
    {
        return User::class;
    }

    public function admin(): self
    {
        return $this->with(['roles' => ['ROLE_ADMIN']]);
    }

    public function withTwoFactor(string $secret = self::TOTP_SECRET): self
    {
        return $this->with(['totpSecret' => $secret]);
    }

    /**
     * A member who did not click the link of the confirmation email yet.
     */
    public function unverified(): self
    {
        return $this->with(['verifiedAt' => null]);
    }

    protected function defaults(): array
    {
        return [
            'email' => self::faker()->unique()->safeEmail(),
            'firstName' => self::faker()->firstName(),
            'lastName' => self::faker()->lastName(),
            'gender' => self::faker()->randomElement(Gender::cases()),
            'password' => self::DEFAULT_PASSWORD,
            'verifiedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-1 year')),
        ];
    }

    protected function initialize(): static
    {
        // The "password" attribute holds the plain password: it is hashed here.
        return $this->afterInstantiate(function (User $user): void {
            $user->setPassword($this->passwordHasher->hashPassword($user, (string) $user->getPassword()));
        });
    }
}
