<?php

namespace App\Service\Analytics;

/**
 * Where an IP address comes from, as App\Service\Analytics\IpLocator finds it.
 */
final readonly class IpLocation
{
    public function __construct(
        /** ISO 3166-1 alpha-2 code, in capital letters, such as "DZ". */
        public ?string $country = null,
        public ?string $city = null,
        /** The Internet service provider, or the name of the network (AS). */
        public ?string $fai = null,
    ) {
    }

    public function isEmpty(): bool
    {
        return null === $this->country && null === $this->city && null === $this->fai;
    }
}
