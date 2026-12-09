<?php

namespace App\Entity\Territory;

use App\Entity\BaseEntity;
use App\Repository\Territory\AlgerianCommuneRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A commune of Algeria (1,541 communes). The API returns it in the list of its wilaya.
 */
#[ORM\Entity(repositoryClass: AlgerianCommuneRepository::class)]
#[ORM\UniqueConstraint(columns: ['wilaya_id', 'name_fr'])]
#[UniqueEntity(['wilaya', 'nameFr'])]
class AlgerianCommune extends BaseEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'communes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?AlgerianWilaya $wilaya = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nameFr = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nameEn = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nameAr = null;

    public function __toString(): string
    {
        return (string) $this->nameFr;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWilaya(): ?AlgerianWilaya
    {
        return $this->wilaya;
    }

    public function setWilaya(?AlgerianWilaya $wilaya): static
    {
        $this->wilaya = $wilaya;

        return $this;
    }

    public function getNameFr(): ?string
    {
        return $this->nameFr;
    }

    public function setNameFr(?string $nameFr): static
    {
        $this->nameFr = $nameFr;

        return $this;
    }

    public function getNameEn(): ?string
    {
        return $this->nameEn;
    }

    public function setNameEn(?string $nameEn): static
    {
        $this->nameEn = $nameEn;

        return $this;
    }

    public function getNameAr(): ?string
    {
        return $this->nameAr;
    }

    public function setNameAr(?string $nameAr): static
    {
        $this->nameAr = $nameAr;

        return $this;
    }

    /**
     * @return array{fr: string|null, en: string|null, ar: string|null}
     */
    #[Groups([AlgerianWilaya::ITEM])]
    #[SerializedName('name')]
    public function getNames(): array
    {
        return ['fr' => $this->nameFr, 'en' => $this->nameEn, 'ar' => $this->nameAr];
    }
}
