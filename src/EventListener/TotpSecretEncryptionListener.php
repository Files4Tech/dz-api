<?php

namespace App\EventListener;

use App\Entity\Account\User;
use App\Service\Security\StorageEncryption;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

/**
 * Keeps the TOTP secret of the users encrypted in the database (APP_STORAGE_KEY), and in
 * clear text in the User object. A stolen copy of the database, or a backup, does not
 * give the codes of the two-factor authentication.
 *
 * Without APP_STORAGE_KEY, the secret is saved in clear text and a warning is logged.
 * A secret in clear text is encrypted at the next change of the user.
 */
#[AsEntityListener(event: Events::postLoad, entity: User::class)]
#[AsEntityListener(event: Events::prePersist, entity: User::class)]
#[AsEntityListener(event: Events::postPersist, entity: User::class)]
#[AsEntityListener(event: Events::preUpdate, entity: User::class)]
final readonly class TotpSecretEncryptionListener
{
    public function __construct(
        private StorageEncryption $encryption,
        private LoggerInterface $logger,
    ) {
    }

    public function postLoad(User $user, PostLoadEventArgs $args): void
    {
        $stored = $user->getTotpSecret();
        if (null === $stored || !$this->encryption->isEncryptedValue($stored)) {
            return;
        }

        $secret = $this->encryption->decrypt($stored);
        if (null === $secret) {
            $this->logger->error('The TOTP secret of a user cannot be decrypted: check APP_STORAGE_KEY.', ['user' => $user->getId()]);

            return;
        }

        $user->setTotpSecret($secret);
        // Without this, Doctrine would see a change and write the user again at each flush.
        $args->getObjectManager()->getUnitOfWork()->setOriginalEntityProperty(spl_object_id($user), 'totpSecret', $secret);
    }

    public function prePersist(User $user, PrePersistEventArgs $args): void
    {
        $secret = $user->getTotpSecret();
        if (null !== $secret) {
            $user->setTotpSecret($this->encrypted($secret));
        }
    }

    /**
     * Gives the clear secret back to the object after the insert.
     */
    public function postPersist(User $user, PostPersistEventArgs $args): void
    {
        $stored = $user->getTotpSecret();
        $secret = null === $stored ? null : $this->encryption->decrypt($stored);
        if (null !== $secret) {
            $user->setTotpSecret($secret);
            $args->getObjectManager()->getUnitOfWork()->setOriginalEntityProperty(spl_object_id($user), 'totpSecret', $secret);
        }
    }

    /**
     * Changes the value written in the database only: the object keeps the clear secret.
     */
    public function preUpdate(User $user, PreUpdateEventArgs $args): void
    {
        if (!$args->hasChangedField('totpSecret')) {
            return;
        }

        $secret = $args->getNewValue('totpSecret');
        if (\is_string($secret)) {
            $args->setNewValue('totpSecret', $this->encrypted($secret));
        }
    }

    private function encrypted(#[\SensitiveParameter] string $secret): string
    {
        if ($this->encryption->isEncryptedValue($secret)) {
            return $secret;
        }

        $encrypted = $this->encryption->encrypt($secret);
        if (null === $encrypted) {
            $this->logger->warning('APP_STORAGE_KEY is missing: the TOTP secret is saved in clear text.');

            return $secret;
        }

        return $encrypted;
    }
}
