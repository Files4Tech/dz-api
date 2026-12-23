<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'communes')]
class Commune
{
    #[ORM\Id]
    #[ORM\Column]
    private int $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'wilaya_code', referencedColumnName: 'code', nullable: false)]
    private Wilaya $wilaya;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Daira $daira;

    #[ORM\Column(length: 100)]
    private string $nameFr;

    #[ORM\Column(length: 100)]
    private string $nameEn;

    #[ORM\Column(length: 100)]
    private string $nameAr;

    public function __construct(int $id, Wilaya $wilaya, Daira $daira, string $nameFr, string $nameEn, string $nameAr)
    {
        $this->id = $id;
        $this->wilaya = $wilaya;
        $this->daira = $daira;
        $this->nameFr = $nameFr;
        $this->nameEn = $nameEn;
        $this->nameAr = $nameAr;
    }

    public function __toString(): string
    {
        return $this->nameFr;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getWilaya(): Wilaya
    {
        return $this->wilaya;
    }

    public function getDaira(): Daira
    {
        return $this->daira;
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
