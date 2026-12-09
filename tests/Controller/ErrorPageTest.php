<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Without debug, as in production, Symfony renders the errors with
 * templates/bundles/TwigBundle/Exception/error.html.twig.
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

    public function testBackOfficeWithoutAccountIsNotAnErrorPage(): void
    {
        $client = static::createClient(['debug' => false]);
        $client->request('GET', '/admin');

        // A visitor is sent to the login page, not to a 403 page.
        $this->assertResponseRedirects();
    }
}
