<?php

namespace App\Tests\Command\Analytics;

use App\Entity\Account\User;
use App\Entity\Account\UserLogin;
use App\Entity\Analytics\ApiCall;
use App\Entity\Analytics\ArchivedVisitCount;
use App\Entity\Analytics\PageVisit;
use App\Entity\Contact\ContactMessage;
use App\Enum\Contact\ContactSubject;
use App\Factory\Account\UserFactory;
use App\Repository\Analytics\ArchivedVisitCountRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Test\ResetDatabase;

final class PurgeTracesCommandTest extends KernelTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    public function testTracesOlderThanTheLimitAreDeleted(): void
    {
        self::mockTime('2026-12-09 12:00');
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:analytics:purge-traces'));
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        foreach (['2026-12-01', '2025-01-01'] as $date) {
            $at = new \DateTimeImmutable($date);
            $entityManager->persist(new PageVisit('/fr', '127.0.0.1', $at));
            $entityManager->persist(new ApiCall('GET', '/api/v1/wilayas', 200, '127.0.0.1', $at));
            $entityManager->persist((new UserLogin())->setLoggedInAt($at)->setIdentifier('user@example.com'));
        }
        $entityManager->flush();

        $command->execute(['--days' => 30]);

        $command->assertCommandIsSuccessful();
        foreach ([PageVisit::class, ApiCall::class, UserLogin::class] as $class) {
            $this->assertSame(1, $entityManager->getRepository($class)->count(), $class);
        }
    }

    public function testPurgeKeepsTheNumberOfDeletedVisitsOfEachPage(): void
    {
        self::mockTime('2026-12-09 12:00');
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:analytics:purge-traces'));
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist((new ArchivedVisitCount('/contact', false))->add(5));
        foreach (['2025-01-01', '2025-01-02', '2026-12-01'] as $date) {
            $entityManager->persist((new PageVisit('/fr/contact', '127.0.0.1', new \DateTimeImmutable($date)))->setGlobalPage('/contact'));
        }
        $entityManager->persist((new PageVisit('/fr/tools/svg-maps/algeria-wilayas.svg', '127.0.0.1', new \DateTimeImmutable('2025-01-01')))
            ->setGlobalPage('/tools/svg-maps/algeria-wilayas.svg')
            ->setDownload(true));
        $entityManager->flush();

        $command->execute(['--days' => 30]);

        $command->assertCommandIsSuccessful();
        $archive = static::getContainer()->get(ArchivedVisitCountRepository::class);
        $this->assertSame(7, $archive->sumPageVisits());
        $this->assertSame(1, $archive->sumDownloadsUnder('/tools/svg-maps/'));
        $this->assertSame(1, $entityManager->getRepository(PageVisit::class)->count());
    }

    public function testContactMessagesOlderThanThreeYearsAreDeleted(): void
    {
        self::mockTime('2026-12-09 12:00');
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:analytics:purge-traces'));
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        foreach (['old', 'recent'] as $name) {
            $entityManager->persist((new ContactMessage())
                ->setName($name)
                ->setEmail($name.'@example.com')
                ->setSubject(ContactSubject::Feature)
                ->setMessage('A message of the contact form.'));
        }
        $entityManager->flush();
        // BaseEntity sets the creation date with the system clock: the test changes it in the database.
        $entityManager->getConnection()->executeStatement("UPDATE contact_message SET created_at = '2023-06-01 00:00:00' WHERE name = 'old'");

        $command->execute([]);

        $command->assertCommandIsSuccessful();
        $entityManager->clear();
        $messages = $entityManager->getRepository(ContactMessage::class)->findAll();
        $this->assertCount(1, $messages);
        $this->assertSame('recent', $messages[0]->getName());
    }

    public function testAccountsNotConfirmedWithinSevenDaysAreDeleted(): void
    {
        self::mockTime('2026-12-09 12:00');
        $command = new CommandTester((new Application(self::bootKernel()))->find('app:analytics:purge-traces'));
        UserFactory::createOne(['email' => 'old-unverified@example.com', 'verifiedAt' => null, 'locale' => 'en']);
        UserFactory::createOne(['email' => 'recent-unverified@example.com', 'verifiedAt' => null]);
        // A confirmed member who asked for a new address and never clicked the link keeps the account.
        UserFactory::createOne(['email' => 'old-verified@example.com', 'pendingEmail' => 'never-confirmed@example.com']);
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->getConnection()->executeStatement("UPDATE `user` SET created_at = '2026-11-01 00:00:00' WHERE email LIKE 'old-%'");
        $entityManager->getConnection()->executeStatement("UPDATE `user` SET created_at = '2026-12-08 00:00:00' WHERE email LIKE 'recent-%'");
        $entityManager->clear();

        $command->execute([]);

        $command->assertCommandIsSuccessful();
        $emails = array_map(static fn (User $user): string => (string) $user->getEmail(), UserFactory::all());
        sort($emails);
        $this->assertSame(['old-verified@example.com', 'recent-unverified@example.com'], $emails);

        // The member is told, in the language of the registration.
        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertEmailAddressContains($email, 'To', 'old-unverified@example.com');
        $this->assertEmailSubjectContains($email, 'Your DZ API account was deleted');
    }
}
