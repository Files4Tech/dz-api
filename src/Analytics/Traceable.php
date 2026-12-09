<?php

namespace App\Analytics;

/**
 * A trace that App\Analytics\TrafficRecorder saves: a page visit, a login, an API call.
 */
interface Traceable
{
    public function getIpAddress(): ?string;

    public function setLocation(IpLocation $location): void;
}
