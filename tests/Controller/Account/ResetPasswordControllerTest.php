<?php

namespace App\Tests\Controller\Account;

use App\Entity\Account\User;
use App\Repository\Account\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ResetPasswordControllerTest extends WebTestCase
{
    use ResetDatabase;

    private const NEW_PASSWORD = 'Sable-Tassili-Oasis-2026!';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // The CSRF tokens of this app are stateless: Symfony checks the Origin header.
        $this->client->setServerParameter('HTTP_ORIGIN', 'http://localhost');
    }

    public function testUserCanResetThePassword(): void
    {
        $user = (new User())
            ->setEmail('me@example.com')
            ->setPassword('a-test-password-that-will-be-changed-later')
            ->setFirstName('Amine')
            ->setLastName('Benali');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        $this->client->request('GET', '/fr/reset-password');

        $this->assertResponseIsSuccessful();
        $this->assertPageTitleContains('Mot de passe oublié');

        $this->client->submitForm('reset-request-submit', [
            'reset_password_request_form[email]' => 'me@example.com',
        ]);

        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertNotNull($email);
        // The same sender as the other emails of the site.
        $this->assertEmailAddressContains($email, 'from', 'contact@example.com');
        $this->assertSame('DZ API', $email->getFrom()[0]->getName());
        $this->assertEmailAddressContains($email, 'to', 'me@example.com');
        $this->assertEmailSubjectContains($email, 'Réinitialisation');
        $this->assertEmailHtmlBodyContains($email, 'Bonjour Amine');

        $this->assertResponseRedirects('/fr/reset-password/check-email');
        $this->client->followRedirect();
        $this->assertPageTitleContains('Vérifiez votre boîte mail');

        $htmlBody = $email->getHtmlBody();
        $this->assertIsString($htmlBody);
        $this->assertMatchesRegularExpression('#/fr/reset-password/reset/[a-zA-Z0-9]+#', $htmlBody);
        preg_match('#(/fr/reset-password/reset/[a-zA-Z0-9]+)#', $htmlBody, $resetLink);

        $this->client->request('GET', $resetLink[1]);
        $this->assertResponseRedirects('/fr/reset-password/reset');
        $this->client->followRedirect();

        $this->client->submitForm('reset-submit', [
            'change_password_form[plainPassword][first]' => self::NEW_PASSWORD,
            'change_password_form[plainPassword][second]' => self::NEW_PASSWORD,
        ]);

        $this->assertResponseRedirects('/fr/login');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'Votre mot de passe a été modifié');

        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'me@example.com']);
        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue(static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, self::NEW_PASSWORD));
        // The link came by email: the address is confirmed.
        $this->assertTrue($user->isVerified());
    }

    public function testDifferentPasswordsAreRejected(): void
    {
        $user = (new User())
            ->setEmail('me@example.com')
            ->setPassword('a-test-password-that-will-be-changed-later')
            ->setFirstName('Amine')
            ->setLastName('Benali');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        $this->client->request('GET', '/fr/reset-password');
        $this->client->submitForm('reset-request-submit', [
            'reset_password_request_form[email]' => 'me@example.com',
        ]);
        $htmlBody = (string) $this->getMailerMessage()?->getHtmlBody();
        preg_match('#(/fr/reset-password/reset/[a-zA-Z0-9]+)#', $htmlBody, $resetLink);
        $this->client->request('GET', $resetLink[1]);
        $this->client->followRedirect();

        $this->client->submitForm('reset-submit', [
            'change_password_form[plainPassword][first]' => self::NEW_PASSWORD,
            'change_password_form[plainPassword][second]' => 'another-password-2026',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.field-errors', 'Les deux mots de passe ne sont pas identiques.');
    }
}
