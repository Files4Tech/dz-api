<?php

namespace App\Tests\Controller\Admin;

use App\Factory\Account\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DocumentationControllerTest extends WebTestCase
{
    use ResetDatabase;

    public function testAdministratorReadsTheTechnicalDocumentation(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::new()->admin()->create());

        $client->request('GET', '/admin/documentation/index.html');
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'text/html; charset=UTF-8');
        $this->assertSelectorTextContains('h1', 'DZ API');

        $client->request('GET', '/admin/documentation/assets/style.css');
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'text/css; charset=UTF-8');

        $client->request('GET', '/admin/documentation/missing.html');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testMemberCannotReadIt(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::createOne());

        $client->request('GET', '/admin/documentation/index.html');

        $this->assertResponseStatusCodeSame(403);
    }
}
