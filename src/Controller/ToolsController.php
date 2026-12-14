<?php

namespace App\Controller;

use App\Repository\Calendar\AlgerianHolidayRepository;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The Tools pages: what the site offers besides the APIs, such as files to download, code to copy and a calendar.
 */
#[Route('/tools')]
final class ToolsController extends AbstractController
{
    /** The files of templates/tools/geojson_maps.html.twig, in public/geojson/. */
    private const GEOJSON_MAPS = [
        'algeria-country',
        'algeria-wilayas',
        'algeria-wilayas-light',
        'algeria-wilayas-centers',
        'algeria-dairas',
        'algeria-communes',
    ];

    /** The files of templates/tools/territory_data.html.twig, in public/territory/, with their content type. */
    private const TERRITORY_FILES = [
        'algeria-wilayas.csv' => 'text/csv',
        'algeria-dairas.csv' => 'text/csv',
        'algeria-communes.csv' => 'text/csv',
        'algeria-wilayas.json' => 'application/json',
        'algeria-dairas.json' => 'application/json',
        'algeria-communes.json' => 'application/json',
        'algeria-territory.json' => 'application/json',
        'algeria-territory.sql' => 'application/sql',
    ];

    /** The files of templates/tools/svg_maps.html.twig, in public/images/cards/. */
    private const SVG_MAPS = [
        'algeria-wilayas' => 'carte-dz.svg',
        'algeria-wilayas-names-fr' => 'carte-dz-noms.svg',
        'algeria-wilayas-names-ar' => 'carte-dz-noms-ar.svg',
    ];

    /** The files of templates/tools/communes_map.html.twig, with their folder. */
    private const COMMUNES_MAP_FILES = [
        'algeria-communes-map.js' => 'public/js/tools',
        'algeria-communes-map.json' => 'public/territory',
    ];

    /** The files of templates/tools/form_components.html.twig, with their folder. */
    private const FORM_COMPONENTS = [
        'territory-select.js' => 'public/js/tools',
        'TerritorySelect.jsx' => 'resources/tools/form-components',
        'TerritorySelect.vue' => 'resources/tools/form-components',
        'territory-select.alpine.html' => 'resources/tools/form-components',
    ];

    /** The files of templates/tools/wilaya_finder.html.twig, with their folder. */
    private const WILAYA_FINDER_FILES = [
        'find-wilaya.js' => 'public/js/tools',
        'WilayaFinder.php' => 'resources/tools/wilaya-finder',
        'find_wilaya.py' => 'resources/tools/wilaya-finder',
        'algeria-wilaya-names.json' => 'resources/tools/wilaya-finder',
    ];

    /**
     * The archives of templates/tools/framework_data.html.twig, in resources/tools/framework-data/, with
     * the folder of the archive that receives the JSON files of public/territory/.
     */
    private const FRAMEWORKS = [
        'laravel' => 'database/data',
        'symfony' => 'src/DataFixtures/data',
        'django' => 'algeria/data',
        'prisma' => 'prisma/data',
    ];

    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    #[Route('', name: 'app_tools', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('tools/index.html.twig');
    }

    /**
     * The holidays of the database, which the API also gives. Without a year, the current year.
     */
    #[Route('/holidays-calendar/{year}', name: 'app_tools_holidays_calendar', requirements: ['year' => '\d{4}'], methods: ['GET'])]
    public function holidaysCalendar(AlgerianHolidayRepository $repository, ClockInterface $clock, ?int $year = null): Response
    {
        $today = $clock->now()->setTimezone(new \DateTimeZone('Africa/Algiers'));
        $currentYear = (int) $today->format('Y');
        $year ??= $currentYear;

        $years = array_unique([...$repository->findYears(), $currentYear]);
        sort($years);
        if (!\in_array($year, $years, true)) {
            throw $this->createNotFoundException(\sprintf('No public holiday in %d.', $year));
        }

        $holidays = [];
        foreach ($repository->findByYear($year) as $holiday) {
            $holidays[$holiday->getDate()->format('Y-m-d')][] = $holiday;
        }

        return $this->render('tools/holidays_calendar.html.twig', [
            'year' => $year,
            'years' => $years,
            'today' => $today->format('Y-m-d'),
            'holidays' => $holidays,
        ]);
    }

    #[Route('/territory-data', name: 'app_tools_territory_data', methods: ['GET'])]
    public function territoryData(#[Autowire('%kernel.project_dir%/public/territory')] string $directory): Response
    {
        return $this->render('tools/territory_data.html.twig', [
            'snippets' => [
                'html_fr' => file_get_contents($directory.'/wilayas-select-fr.html'),
                'js_fr' => file_get_contents($directory.'/communes-select-fr.js'),
                'html_ar' => file_get_contents($directory.'/wilayas-select-ar.html'),
                'js_ar' => file_get_contents($directory.'/communes-select-ar.js'),
            ],
        ]);
    }

    #[Route('/territory-data/{file}', name: 'app_tools_territory_data_download', requirements: ['file' => '[a-z-]+\.(csv|json|sql)'], methods: ['GET'])]
    public function downloadTerritoryData(string $file, #[Autowire('%kernel.project_dir%/public/territory')] string $directory): BinaryFileResponse
    {
        $type = self::TERRITORY_FILES[$file] ?? throw $this->createNotFoundException(\sprintf('The file "%s" does not exist.', $file));

        $response = new BinaryFileResponse($directory.'/'.$file, headers: ['Content-Type' => $type]);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $file);

        return $response;
    }

    #[Route('/geojson-maps', name: 'app_tools_geojson_maps', methods: ['GET'])]
    public function geojsonMaps(): Response
    {
        return $this->render('tools/geojson_maps.html.twig');
    }

    #[Route('/geojson-maps/{name}.geojson', name: 'app_tools_geojson_map_download', requirements: ['name' => '[a-z-]+'], methods: ['GET'])]
    public function downloadGeojsonMap(string $name, #[Autowire('%kernel.project_dir%/public/geojson')] string $directory): BinaryFileResponse
    {
        if (!\in_array($name, self::GEOJSON_MAPS, true)) {
            throw $this->createNotFoundException(\sprintf('The GeoJSON map "%s" does not exist.', $name));
        }

        $response = new BinaryFileResponse($directory.'/'.$name.'.geojson', headers: ['Content-Type' => 'application/geo+json']);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $name.'.geojson');

        return $response;
    }

    #[Route('/svg-maps', name: 'app_tools_svg_maps', methods: ['GET'])]
    public function svgMaps(): Response
    {
        return $this->render('tools/svg_maps.html.twig');
    }

    #[Route('/svg-maps/{name}.svg', name: 'app_tools_svg_map_download', requirements: ['name' => '[a-z-]+'], methods: ['GET'])]
    public function downloadSvgMap(string $name, #[Autowire('%kernel.project_dir%/public/images/cards')] string $directory): BinaryFileResponse
    {
        $file = self::SVG_MAPS[$name] ?? throw $this->createNotFoundException(\sprintf('The SVG map "%s" does not exist.', $name));

        $response = new BinaryFileResponse($directory.'/'.$file, headers: ['Content-Type' => 'image/svg+xml']);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $name.'.svg');

        return $response;
    }

    #[Route('/communes-map', name: 'app_tools_communes_map', methods: ['GET'])]
    public function communesMap(): Response
    {
        return $this->render('tools/communes_map.html.twig');
    }

    #[Route('/communes-map/{file}', name: 'app_tools_communes_map_download', requirements: ['file' => '[a-z.-]+'], methods: ['GET'])]
    public function downloadCommunesMap(string $file): BinaryFileResponse
    {
        $directory = self::COMMUNES_MAP_FILES[$file] ?? throw $this->createNotFoundException(\sprintf('The file "%s" does not exist.', $file));

        return $this->downloadCode($directory.'/'.$file);
    }

    #[Route('/interactive-map', name: 'app_tools_interactive_map', methods: ['GET'])]
    public function interactiveMap(): Response
    {
        return $this->render('tools/interactive_map.html.twig');
    }

    #[Route('/interactive-map/algeria-map.js', name: 'app_tools_interactive_map_download', methods: ['GET'])]
    public function downloadInteractiveMap(): BinaryFileResponse
    {
        return $this->downloadCode('public/js/tools/algeria-map.js');
    }

    #[Route('/framework-data', name: 'app_tools_framework_data', methods: ['GET'])]
    public function frameworkData(): Response
    {
        $readmes = [];
        foreach (array_keys(self::FRAMEWORKS) as $framework) {
            $readmes[ucfirst($framework)] = file_get_contents($this->projectDir.'/resources/tools/framework-data/'.$framework.'/README.md');
        }

        return $this->render('tools/framework_data.html.twig', ['readmes' => $readmes]);
    }

    #[Route('/framework-data/algeria-{framework}.zip', name: 'app_tools_framework_data_download', requirements: ['framework' => '[a-z]+'], methods: ['GET'])]
    public function downloadFrameworkData(string $framework): BinaryFileResponse
    {
        $dataDirectory = self::FRAMEWORKS[$framework] ?? throw $this->createNotFoundException(\sprintf('There is no archive for "%s".', $framework));

        $file = (string) tempnam(sys_get_temp_dir(), 'dzapi');
        $zip = new \ZipArchive();
        $zip->open($file, \ZipArchive::OVERWRITE);
        foreach ((new Finder())->files()->in($this->projectDir.'/resources/tools/framework-data/'.$framework)->sortByName() as $source) {
            $zip->addFile($source->getPathname(), 'algeria-'.$framework.'/'.$source->getRelativePathname());
        }
        foreach (['wilayas', 'dairas', 'communes'] as $name) {
            $zip->addFile($this->projectDir.'/public/territory/algeria-'.$name.'.json', 'algeria-'.$framework.'/'.$dataDirectory.'/algeria-'.$name.'.json');
        }
        $zip->close();

        $response = new BinaryFileResponse($file, headers: ['Content-Type' => 'application/zip']);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'algeria-'.$framework.'.zip');

        return $response->deleteFileAfterSend();
    }

    #[Route('/form-components', name: 'app_tools_form_components', methods: ['GET'])]
    public function formComponents(): Response
    {
        return $this->render('tools/form_components.html.twig', ['files' => $this->readFiles(self::FORM_COMPONENTS)]);
    }

    #[Route('/form-components/{file}', name: 'app_tools_form_component_download', requirements: ['file' => '[A-Za-z.-]+'], methods: ['GET'])]
    public function downloadFormComponent(string $file): BinaryFileResponse
    {
        $directory = self::FORM_COMPONENTS[$file] ?? throw $this->createNotFoundException(\sprintf('The file "%s" does not exist.', $file));

        return $this->downloadCode($directory.'/'.$file);
    }

    #[Route('/wilaya-finder', name: 'app_tools_wilaya_finder', methods: ['GET'])]
    public function wilayaFinder(): Response
    {
        return $this->render('tools/wilaya_finder.html.twig', ['files' => $this->readFiles(self::WILAYA_FINDER_FILES)]);
    }

    #[Route('/wilaya-finder/{file}', name: 'app_tools_wilaya_finder_download', requirements: ['file' => '[A-Za-z_.-]+'], methods: ['GET'])]
    public function downloadWilayaFinder(string $file): BinaryFileResponse
    {
        $directory = self::WILAYA_FINDER_FILES[$file] ?? throw $this->createNotFoundException(\sprintf('The file "%s" does not exist.', $file));

        return $this->downloadCode($directory.'/'.$file);
    }

    /**
     * @param array<string, string> $files the folders, indexed by file name
     *
     * @return array<string, string> the contents, indexed by file name
     */
    private function readFiles(array $files): array
    {
        $contents = [];
        foreach ($files as $file => $directory) {
            $contents[$file] = (string) file_get_contents($this->projectDir.'/'.$directory.'/'.$file);
        }

        return $contents;
    }

    /**
     * The source code is sent as text: the browser must not run it.
     */
    private function downloadCode(string $path): BinaryFileResponse
    {
        $response = new BinaryFileResponse($this->projectDir.'/'.$path, headers: ['Content-Type' => 'text/plain; charset=UTF-8']);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, basename($path));

        return $response;
    }
}
