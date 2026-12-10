<?php

namespace App\Service\Analytics;

/**
 * A trace that App\Service\Analytics\TrafficRecorder saves: a page visit, a login, an API call.
 */
interface Traceable
{
    public function getIpAddress(): ?string;

    public function setLocation(IpLocation $location): void;
}
