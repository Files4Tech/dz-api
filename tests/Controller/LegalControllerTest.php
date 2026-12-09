<?php

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LegalControllerTest extends WebTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function pageProvider(): iterable
    {
        yield 'Legal notice in French' => ['/fr/legal-notice', 'Mentions légales'];
        yield 'Legal notice in English' => ['/en/legal-notice', 'Legal notice'];
        yield 'Legal notice in Arabic' => ['/ar/legal-notice', 'البيانات القانونية'];
        yield 'Privacy policy in French' => ['/fr/privacy', 'Politique de confidentialité'];
        yield 'Privacy policy in English' => ['/en/privacy', 'Privacy policy'];
        yield 'Privacy policy in Arabic' => ['/ar/privacy', 'سياسة الخصوصية'];
    }

    #[DataProvider('pageProvider')]
    public function testLegalPageIsDisplayedInEachLocale(string $url, string $title): void
    {
        $client = static::createClient();
        $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', $title);
        // The parameter app.legal is empty in the tests: the missing facts are marked.
        $this->assertSelectorExists('.legal .legal-todo');
    }

    public function testFooterLinksToTheLegalPages(): void
    {
        $client = static::createClient();
        $client->request('GET', '/en');

        $this->assertSelectorExists('footer a[href="/en/legal-notice"]');
        $this->assertSelectorExists('footer a[href="/en/privacy"]');
    }

    public function testRetentionPeriodsMatchThePurgeCommand(): void
    {
        $client = static::createClient();
        $client->request('GET', '/en/privacy');

        // App\Command\Analytics\PurgeTracesCommand deletes the traces after 395 days and the messages after 3 years.
        $this->assertSelectorTextContains('.legal', '13 months');
        $this->assertSelectorTextContains('.legal', '3 years');
        $this->assertSelectorTextContains('.legal', '7 days');
    }
}
