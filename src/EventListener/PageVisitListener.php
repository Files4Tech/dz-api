<?php

namespace App\EventListener;

use App\Entity\Account\User;
use App\Entity\Analytics\PageVisit;
use App\Service\Analytics\TrafficRecorder;
use App\Service\Analytics\UserAgentParser;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Records each visit of a page of the public site, and each download of a file of the
 * Tools pages, for the statistics of the back office and the public counters.
 * The visits of a logged-in administrator are marked: they count only in the visitors online.
 * The visits of the bots are recorded with their type, and count nowhere.
 *
 * App\Service\Analytics\TrafficRecorder saves the visit after the response is sent.
 */
#[AsEventListener(event: KernelEvents::TERMINATE)]
final readonly class PageVisitListener
{
    /** The back office, the API, and the tools of Symfony are not pages of the public site. */
    private const IGNORED_PATHS = '#^/(admin|api|_profiler|_wdt|_error|login-check|logout)(/|$)#';

    public function __construct(
        private TrafficRecorder $recorder,
        private UserAgentParser $userAgentParser,
        private Security $security,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(TerminateEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();
        $download = $this->isDownload($response);
        if (!$event->isMainRequest() || (!$download && !$this->isPage($response)) || !$this->isVisit($request, $response)) {
            return;
        }

        $userAgent = $request->headers->get('User-Agent');
        $member = $this->security->getUser();
        $route = $request->attributes->get('_canonical_route') ?? $request->attributes->get('_route');

        $this->recorder->record((new PageVisit(mb_substr($request->getPathInfo(), 0, 255), (string) $request->getClientIp(), $this->clock->now()))
            ->setGlobalPage(mb_substr($this->getGlobalPage($request), 0, 255))
            ->setRoute('app_root' === $route ? 'app_home' : $route)
            ->setLocale($request->getLocale())
            ->setVisitorType($this->userAgentParser->getVisitorType($userAgent))
            ->setBotName($this->userAgentParser->getBotName($userAgent))
            ->setDevice($this->userAgentParser->getDevice($userAgent))
            ->setBrowser($this->userAgentParser->getBrowser($userAgent))
            ->setOperatingSystem($this->userAgentParser->getOperatingSystem($userAgent))
            ->setUserAgent($userAgent)
            ->setReferrer($this->getExternalReferrer($request))
            ->setMember($member instanceof User ? $member : null)
            ->setDownload($download)
            ->setAdmin($this->security->isGranted('ROLE_ADMIN')));
    }

    /**
     * The path without the locale: "/fr/contact" and "/ar/contact" are the same page, "/contact".
     */
    private function getGlobalPage(Request $request): string
    {
        $page = preg_replace('#^/'.preg_quote($request->getLocale(), '#').'(?=/|$)#', '', $request->getPathInfo());

        return '' === $page ? '/' : (string) $page;
    }

    private function isVisit(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->isSuccessful()
            && !preg_match(self::IGNORED_PATHS, $request->getPathInfo())
            && null !== $request->getClientIp();
    }

    private function isPage(Response $response): bool
    {
        return str_contains((string) $response->headers->get('Content-Type'), 'text/html');
    }

    private function isDownload(Response $response): bool
    {
        return str_starts_with((string) $response->headers->get('Content-Disposition'), 'attachment');
    }

    private function getExternalReferrer(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('Referer'), \PHP_URL_HOST);
        if (!\is_string($host) || $host === $request->getHost()) {
            return null;
        }

        return mb_substr($host, 0, 255);
    }
}
