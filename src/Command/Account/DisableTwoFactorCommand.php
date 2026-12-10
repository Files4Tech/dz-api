<?php

namespace App\Command\Account;

use App\Entity\Account\User;
use App\Repository\Account\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * For a member, or an administrator, who lost the phone with the authenticator app: the
 * next login asks for the password only. An administrator then turns the two-factor
 * authentication on again before entering the back office.
 */
#[AsCommand(
    name: 'app:account:disable-two-factor',
    description: 'Turns off the two-factor authentication of an account, for a member who lost the authenticator app.',
)]
final readonly class DisableTwoFactorCommand
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('Email address of the account')] string $email): int
    {
        $user = $this->userRepository->findOneBy(['email' => $email]);
        if (!$user instanceof User) {
            $io->error(\sprintf('No account has the address %s.', $email));

            return 1;
        }

        if (!$user->isTotpAuthenticationEnabled()) {
            $io->note(\sprintf('The two-factor authentication of %s is already off.', $email));

            return 0;
        }

        $user->setTotpSecret(null);
        $this->entityManager->flush();
        $io->success(\sprintf('The two-factor authentication of %s is off.', $email));

        return 0;
    }
}
