<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The Tools pages: what the site offers besides the APIs, such as files to download.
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

    #[Route('', name: 'app_tools', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('tools/index.html.twig');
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
}
