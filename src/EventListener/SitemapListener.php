<?php

namespace App\EventListener;

use App\Repository\Api\ApiServiceRepository;
use Presta\SitemapBundle\Event\SitemapPopulateEvent;
use Presta\SitemapBundle\Sitemap\Url\GoogleMultilangUrlDecorator;
use Presta\SitemapBundle\Sitemap\Url\UrlConcrete;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/**
 * Gives the public pages to the sitemap, in each language. Add the route of a new
 * public page to ROUTES.
 */
#[AsEventListener]
final readonly class SitemapListener
{
    private const SECTION = 'pages';

    private const ROUTES = [
        'app_home',
        'app_docs',
        'app_docs_authentication',
        'app_tools',
        'app_tools_holidays_calendar',
        'app_tools_territory_data',
        'app_tools_framework_data',
        'app_tools_form_components',
        'app_tools_wilaya_finder',
        'app_tools_communes_map',
        'app_tools_interactive_map',
        'app_tools_geojson_maps',
        'app_tools_svg_maps',
        'app_status',
        'app_contact',
        'app_legal_notice',
        'app_privacy',
    ];

    /**
     * @param list<string> $locales
     */
    public function __construct(
        private ApiServiceRepository $services,
        private Environment $twig,
        #[Autowire(param: 'kernel.enabled_locales')]
        private array $locales,
    ) {
    }

    public function __invoke(SitemapPopulateEvent $event): void
    {
        if (!\in_array($event->getSection(), [null, self::SECTION], true)) {
            return;
        }

        foreach (self::ROUTES as $route) {
            $this->addPage($event, $route);
        }
        foreach ($this->services->findActive() as $service) {
            // A service without a template has no page (see DocsController::show()).
            if ($this->twig->getLoader()->exists($service->getTemplate())) {
                $this->addPage($event, 'app_docs_service', ['slug' => $service->getSlug()]);
            }
        }
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function addPage(SitemapPopulateEvent $event, string $route, array $parameters = []): void
    {
        $urls = [];
        foreach ($this->locales as $locale) {
            $urls[$locale] = $event->getUrlGenerator()->generate($route, ['_locale' => $locale] + $parameters, UrlGeneratorInterface::ABSOLUTE_URL);
        }

        foreach ($urls as $url) {
            $page = new GoogleMultilangUrlDecorator(new UrlConcrete($url));
            foreach ($urls as $locale => $translatedUrl) {
                $page->addLink($translatedUrl, $locale);
            }
            $event->getUrlContainer()->addUrl($page, self::SECTION);
        }
    }
}
