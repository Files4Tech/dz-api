<?php

namespace App\Command\Account;

use App\Entity\Account\User;
use App\Repository\Account\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * The site has no page to create an administrator: this command creates the first one.
 *
 * The password is asked without being shown, so that it does not stay in the history
 * of the shell. When the address belongs to a member, the member becomes an
 * administrator and keeps the password.
 */
#[AsCommand(
    name: 'app:account:create-admin',
    description: 'Creates an administrator, or gives the administrator role to an existing member.',
)]
final class CreateAdminCommand
{
    private const ROLE = 'ROLE_ADMIN';

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Email address of the administrator')] string $email,
        #[Option('First name, asked when it is missing')] string $firstName = '',
        #[Option('Last name, asked when it is missing')] string $lastName = '',
    ): int {
        $user = $this->userRepository->findOneBy(['email' => $email]);
        if ($user instanceof User) {
            if (\in_array(self::ROLE, $user->getRoles(), true)) {
                $io->note(\sprintf('%s is already an administrator.', $email));

                return 0;
            }

            // The administrator who runs the command vouches for the address.
            $user->setRoles([...array_diff($user->getRoles(), ['ROLE_USER']), self::ROLE])->markAsVerified($this->clock->now());
            $this->entityManager->flush();
            $io->success(\sprintf('%s is now an administrator. The password does not change.', $email));

            return 0;
        }

        $user = (new User())
            ->setEmail($email)
            ->setRoles([self::ROLE])
            ->markAsVerified($this->clock->now())
            ->setFirstName('' !== $firstName ? $firstName : (string) $io->ask('First name'))
            ->setLastName('' !== $lastName ? $lastName : (string) $io->ask('Last name'));

        $errors = $this->validator->validate($user);
        if (\count($errors) > 0) {
            foreach ($errors as $error) {
                $io->error(\sprintf('%s: %s', $error->getPropertyPath(), $error->getMessage()));
            }

            return 1;
        }

        $password = (string) $io->askHidden('Password (at least 12 characters)', function (?string $password): string {
            $errors = $this->validator->validate($password, [
                new Assert\NotBlank(),
                new Assert\Length(min: 12, max: 4096),
                new Assert\PasswordStrength(),
            ]);
            if (\count($errors) > 0) {
                throw new \RuntimeException((string) $errors->get(0)->getMessage());
            }

            return (string) $password;
        });
        if ($password !== $io->askHidden('Password again')) {
            $io->error('The two passwords are different.');

            return 1;
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(\sprintf('The administrator %s is created. Log in at /fr/login.', $email));

        return 0;
    }
}
