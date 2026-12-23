<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'wilayas')]
class Wilaya
{
    #[ORM\Id]
    #[ORM\Column(length: 2, options: ['fixed' => true])]
    private string $code;

    #[ORM\Column(length: 100)]
    private string $nameFr;

    #[ORM\Column(length: 100)]
    private string $nameEn;

    #[ORM\Column(length: 100)]
    private string $nameAr;

    public function __construct(string $code, string $nameFr, string $nameEn, string $nameAr)
    {
        $this->code = $code;
        $this->nameFr = $nameFr;
        $this->nameEn = $nameEn;
        $this->nameAr = $nameAr;
    }

    public function __toString(): string
    {
        return $this->nameFr;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getNameFr(): string
    {
        return $this->nameFr;
    }

    public function getNameEn(): string
    {
        return $this->nameEn;
    }

    public function getNameAr(): string
    {
        return $this->nameAr;
    }
}
