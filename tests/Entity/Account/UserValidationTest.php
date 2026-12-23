<?php

namespace App\Tests\Entity\Account;

use App\Entity\Account\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class UserValidationTest extends KernelTestCase
{
    use ResetDatabase;

    public function testEmailMustBeUnique(): void
    {
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);

        $entityManager->persist($this->createUser());
        $entityManager->flush();

        $violations = $container->get(ValidatorInterface::class)->validate($this->createUser());

        $this->assertCount(1, $violations);
        $this->assertSame('email', $violations[0]->getPropertyPath());
    }

    private function createUser(): User
    {
        return (new User())
            ->setEmail('user@example.com')
            ->setPassword('hash')
            ->setFirstName('Amine')
            ->setLastName('Benali');
    }
}
