<?php

namespace App\Tests\Api\Security;

use App\Api\ApiServices;
use App\EventListener\ApiExceptionListener;
use App\Factory\Api\ApiServiceFactory;
use App\Factory\Api\ApiTokenFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ApiErrorTest extends WebTestCase
{
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        ApiTokenFactory::createOne(['service' => ApiServiceFactory::createDefaults()[ApiServices::WILAYAS], 'plainToken' => 'dzapi_test']);
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer dzapi_test');
    }

    public function testUnknownEndpointIsNotFound(): void
    {
        $this->client->request('GET', '/api/postal-codes');

        $this->assertError(404, 'Not Found', 'This resource does not exist.');
        $this->assertStringContainsString('/en/docs', $this->getError()['detail']);
    }

    public function testUnknownWilayaIsNotFound(): void
    {
        $this->client->request('GET', '/api/algerian-wilayas/99');

        $this->assertError(404, 'Not Found', 'This resource does not exist.');
    }

    public function testOtherMethodsThanGetAreNotAllowed(): void
    {
        $this->client->request('POST', '/api/algerian-wilayas');

        $this->assertError(405, 'Method Not Allowed', 'The API accepts GET requests only.');
        $this->assertResponseHasHeader('Allow');
    }

    public function testServerErrorHidesTheMessageOfTheException(): void
    {
        $request = Request::create('/api/algerian-wilayas/16');
        $event = new ExceptionEvent(static::$kernel, $request, HttpKernelInterface::MAIN_REQUEST, new \RuntimeException('SQLSTATE[HY000]: secret details'));

        static::getContainer()->get(ApiExceptionListener::class)($event);

        $response = $event->getResponse();
        $this->assertSame(500, $response?->getStatusCode());
        $error = json_decode((string) $response->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertSame('Internal Server Error', $error['title']);
        $this->assertStringStartsWith('An internal error occurred.', $error['detail']);
        $this->assertStringContainsString('/en/contact', $error['detail']);
        $this->assertStringNotContainsString('SQLSTATE', $error['detail']);
    }

    public function testErrorsOutsideTheApiAreNotChanged(): void
    {
        $event = new ExceptionEvent(static::$kernel, Request::create('/fr/docs'), HttpKernelInterface::MAIN_REQUEST, new \RuntimeException('Error'));

        static::getContainer()->get(ApiExceptionListener::class)($event);

        $this->assertNull($event->getResponse());
    }

    private function assertError(int $status, string $title, string $detail): void
    {
        $this->assertResponseStatusCodeSame($status);
        $this->assertResponseHeaderSame('Content-Type', 'application/problem+json');
        $error = $this->getError();
        $this->assertSame($status, $error['status']);
        $this->assertSame($title, $error['title']);
        $this->assertStringContainsString($detail, $error['detail']);
    }

    /**
     * @return array<string, mixed>
     */
    private function getError(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
