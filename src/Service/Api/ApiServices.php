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
    public const LOCATE = 'locate';
    public const POSTAL_CODES = 'postal-codes';
    public const EXCHANGE_RATES = 'exchange-rates';
    public const SCHOOL_HOLIDAYS = 'school-holidays';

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
        self::LOCATE => 'target',
        self::POSTAL_CODES => 'mail',
        self::EXCHANGE_RATES => 'exchange',
        self::SCHOOL_HOLIDAYS => 'school',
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
        self::LOCATE => '/api/v1/locate?lat=35.6971&lon=-0.6337',
        self::POSTAL_CODES => '/api/v1/postal-codes/03001',
        self::EXCHANGE_RATES => '/api/v1/exchange-rates',
        self::SCHOOL_HOLIDAYS => '/api/v1/school-holidays/2026-2027',
    ];
}
