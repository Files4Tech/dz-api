<?php

namespace App\Tests\Controller\Admin\Analytics;

use App\Factory\Account\UserFactory;
use App\Repository\Analytics\SentEmailRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mailer\MailerInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class SentEmailCrudControllerTest extends WebTestCase
{
    use ResetDatabase;

    public function testAdministratorReadsTheCopyOfAnEmail(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());
        static::getContainer()->get(MailerInterface::class)->send((new TemplatedEmail())
            ->from('contact@example.com')
            ->to('membre@example.com')
            ->subject('Confirmez votre adresse')
            ->html("<p>Bonjour</p>\n<script>alert(1)</script>"));

        $client->request('GET', '/admin');
        $client->clickLink('E-mails envoyés');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('table.datagrid', 'Confirmez votre adresse');
        $this->assertSelectorTextContains('table.datagrid', 'membre@example.com');

        $id = static::getContainer()->get(SentEmailRepository::class)->findOneBy([])->getId();
        $client->request('GET', static::getContainer()->get('router')->generate('admin_sent_email_detail', ['entityId' => $id]));
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body.ea-detail', 'membre@example.com');
        // The HTML of the email stays in a sandboxed frame, as an attribute value.
        $this->assertSelectorExists('iframe.dz-email-preview[sandbox=""]');
        $this->assertStringContainsString('<script>alert(1)</script>', $client->getCrawler()->filter('iframe.dz-email-preview')->attr('srcdoc'));
        $this->assertStringNotContainsString('<script>alert(1)</script>', (string) $client->getResponse()->getContent());
    }
}
