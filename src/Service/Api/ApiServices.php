<?php

namespace App\Service\Api;

/**
 * The API services of the site. app:api:sync-services creates them in the database.
 *
 * The texts are in translations/messages.*.yaml, under docs.services.{slug}.
 * The documentation page is templates/docs/services/{slug}.html.twig.
 */
final class ApiServices
{
    public const HOLIDAYS = 'holidays';
    public const WILAYAS = 'wilayas';
    public const DAIRAS = 'dairas';
    public const COMMUNES = 'communes';

    /**
     * The icon of each service, in the order of the documentation menu.
     *
     * @var array<string, string>
     */
    public const ICONS = [
        self::HOLIDAYS => 'calendar',
        self::WILAYAS => 'map',
        self::DAIRAS => 'layers',
        self::COMMUNES => 'pin',
    ];

    /**
     * A call of each service, for the example shown with a new token in the account page.
     *
     * @var array<string, string>
     */
    public const EXAMPLE_PATHS = [
        self::HOLIDAYS => '/api/v1/algerian-holidays/2027',
        self::WILAYAS => '/api/v1/wilayas/16',
        self::DAIRAS => '/api/v1/dairas?wilaya=25',
        self::COMMUNES => '/api/v1/communes?daira=1601',
    ];
}
