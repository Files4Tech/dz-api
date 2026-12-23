<?php

namespace App\Service\Territory;

use App\Entity\Territory\AlgerianWilaya;

/**
 * A daïra or a commune: an entity that gets a code and a slug from TerritoryIdentifiers.
 */
interface TerritoryUnit
{
    public function getCode(): ?string;

    public function setCode(?string $code): static;

    public function getSlug(): ?string;

    public function setSlug(?string $slug): static;

    public function getNameFr(): ?string;

    public function getWilaya(): ?AlgerianWilaya;
}
