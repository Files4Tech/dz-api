<?php

namespace App\Tests\Controller\Account;

use App\Entity\Account\User;
use App\Entity\Analytics\PageVisit;
use App\Entity\Newsletter\NewsletterSubscriber;
use App\Factory\Account\UserFactory;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use App\Repository\Account\UserRepository;
use App\Repository\Analytics\PageVisitRepository;
use App\Repository\Analytics\SentEmailRepository;
use App\Repository\Api\ApiTokenRepository;
use App\Repository\Newsletter\NewsletterSubscriberRepository;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mailer\MailerInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class PersonalDataControllerTest extends WebTestCase
{
    use ResetDatabase;

    private const EMAIL = 'membre@example.com';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->setServerParameter('HTTP_ORIGIN', 'http://localhost');
    }

    public function testMemberDownloadsTheData(): void
    {
        $user = $this->createMember();
        $this->recordVisit($user, '/fr/contact');
        $this->recordVisit(UserFactory::createOne(), '/fr/docs');
        $this->sendEmail(self::EMAIL, 'Bienvenue');
        $this->sendEmail('autre@example.com', 'Autre');

        $this->client->request('GET', '/fr/account/data');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Disposition', 'attachment; filename=dz-api-data.json');
        $data = json_decode($this->client->getInternalResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertSame(self::EMAIL, $data['account']['email']);
        $this->assertSame(self::EMAIL, $data['newsletter']['email']);
        $this->assertSame(ApiServices::HOLIDAYS, $data['api_tokens'][0]['service']);
        $this->assertSame(['/fr/contact'], array_column($data['page_visits'], 'page'));
        $this->assertArrayNotHasKey('sent_emails', $data);
        $this->assertArrayNotHasKey('password', $data['account']);
    }

    public function testMemberDeletesTheAccountWithThePassword(): void
    {
        $this->recordVisit($this->createMember(), '/fr/contact');
        $this->sendEmail(self::EMAIL, 'Bienvenue');
        $this->sendEmail('autre@example.com', 'Autre');

        $this->client->request('GET', '/fr/account/delete');
        $this->client->submitForm('account-delete', ['password' => 'wrong password']);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-error', "Le mot de passe n'est pas correct");
        $this->assertNotNull($this->findMember());

        $this->client->submitForm('account-delete', ['password' => UserFactory::DEFAULT_PASSWORD]);
        $this->assertResponseRedirects('/fr/account/deleted');
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();

        $container = static::getContainer();
        $container->get(EntityManagerInterface::class)->clear();
        $this->assertNull($this->findMember());
        $this->assertSame(0, $container->get(ApiTokenRepository::class)->count([]));
        $this->assertSame(0, $container->get(NewsletterSubscriberRepository::class)->count([]));
        // The visit stays, without its link with the account.
        $visit = $container->get(PageVisitRepository::class)->findOneBy(['page' => '/fr/contact']);
        $this->assertNotNull($visit);
        $this->assertNull($visit->getMember());
        // Only the copy of the email sent to the member is deleted.
        $this->assertSame(['Autre'], array_map(static fn ($email): string => $email->getSubject(), $container->get(SentEmailRepository::class)->findAll()));

        $this->client->request('GET', '/fr/account');
        $this->assertResponseRedirects();
    }

    public function testTheLastAdministratorCannotDeleteTheAccount(): void
    {
        $this->client->loginUser(UserFactory::new()->admin()->create(['email' => self::EMAIL]));

        $this->client->request('GET', '/fr/account/delete');
        $this->assertSelectorTextContains('.alert-warning', 'seul administrateur');
        $this->assertSelectorNotExists('#account-delete');

        $this->client->request('POST', '/fr/account/delete', ['password' => UserFactory::DEFAULT_PASSWORD]);
        $this->assertNotNull($this->findMember());
    }

    private function createMember(): User
    {
        $user = UserFactory::createOne(['email' => self::EMAIL]);
        ApiTokenFactory::createOne(['user' => $user, 'service' => ApiServiceFactory::createDefaults()[ApiServices::HOLIDAYS]]);
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist((new NewsletterSubscriber())->setEmail(self::EMAIL));
        $entityManager->flush();
        $this->client->loginUser($user);

        return $user;
    }

    private function recordVisit(User $member, string $page): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist((new PageVisit($page, '203.0.113.7', new \DateTimeImmutable('-1 hour')))->setMember($member));
        $entityManager->flush();
    }

    private function sendEmail(string $to, string $subject): void
    {
        static::getContainer()->get(MailerInterface::class)->send((new TemplatedEmail())->from('contact@example.com')->to($to)->subject($subject)->html('<p>Bonjour</p>'));
    }

    private function findMember(): ?User
    {
        return static::getContainer()->get(UserRepository::class)->findOneBy(['email' => self::EMAIL]);
    }
}
