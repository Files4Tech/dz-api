<?php

namespace App\Tests\Controller;

use App\Tests\EventListener\FailingRequestListener;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Without debug, as in production, Symfony renders the errors with the templates of
 * templates/bundles/TwigBundle/Exception/. It does not see the changed files either: delete
 * var/cache/test after a change of a template, a text or a service.
 */
final class ErrorPageTest extends WebTestCase
{
    public function testUnknownPageShowsTheErrorPageOfTheSite(): void
    {
        $client = static::createClient(['debug' => false]);
        $client->request('GET', '/en/this-page-does-not-exist');

        $this->assertResponseStatusCodeSame(404);
        $this->assertSelectorTextContains('h1', 'Page not found');
        $this->assertSelectorExists('header.site-header');
        $this->assertSelectorExists('meta[name="robots"][content="noindex"]');
        // The language of the URL, not the default language.
        $this->assertSelectorExists('html[lang="en"]');
        $this->assertSelectorExists('a.btn[href="/en"]');
    }

    public function testErrorPageInArabicIsRightToLeft(): void
    {
        $client = static::createClient(['debug' => false]);
        $client->request('GET', '/ar/this-page-does-not-exist');

        $this->assertResponseStatusCodeSame(404);
        $this->assertSelectorExists('html[lang="ar"][dir="rtl"]');
        $this->assertSelectorTextContains('h1', 'الصفحة غير موجودة');
    }

    #[TestWith([400, 'Demande incorrecte'])]
    #[TestWith([401, 'Connexion nécessaire'])]
    #[TestWith([403, 'Accès refusé'])]
    #[TestWith([405, 'Action impossible'])]
    #[TestWith([422, 'Demande incorrecte'])]
    #[TestWith([429, 'Trop de demandes'])]
    public function testEachClientErrorHasItsText(int $status, string $title): void
    {
        $client = static::createClient(['debug' => false]);
        $client->request('GET', '/fr', server: ['TEST_ERROR_STATUS' => $status]);

        $this->assertResponseStatusCodeSame($status);
        $this->assertSelectorTextSame('h1', $title);
        $this->assertSelectorExists('header.site-header');
        $this->assertSelectorTextNotContains('body', FailingRequestListener::MESSAGE);
    }

    #[TestWith([500, 'An error occurred'])]
    #[TestWith([503, 'Site unavailable'])]
    public function testServerErrorPageDoesNotNeedTheDatabase(int $status, string $title): void
    {
        $client = static::createClient(['debug' => false]);
        $client->request('GET', '/en', server: ['TEST_ERROR_STATUS' => $status]);

        $this->assertResponseStatusCodeSame($status);
        $this->assertSelectorTextSame('h1', $title);
        $this->assertSelectorExists('a.btn[href="/en"]');
        // The header and the footer read the database.
        $this->assertSelectorNotExists('header.site-header');
        $this->assertSelectorTextNotContains('body', FailingRequestListener::MESSAGE);
    }

    public function testBackOfficeWithoutAccountIsNotAnErrorPage(): void
    {
        $client = static::createClient(['debug' => false]);
        $client->request('GET', '/admin');

        // A visitor is sent to the login page, not to a 403 page.
        $this->assertResponseRedirects();
    }
}
