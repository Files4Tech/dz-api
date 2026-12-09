<?php

namespace App\Api;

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

    /**
     * The icon of each service, in the order of the documentation menu.
     *
     * @var array<string, string>
     */
    public const ICONS = [
        self::HOLIDAYS => 'calendar',
        self::WILAYAS => 'map',
    ];
}
