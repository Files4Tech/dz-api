<?php

namespace App\Entity\Api;

use App\Entity\BaseEntity;
use App\Repository\Api\ApiServiceRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * An API of the site. A token gives access to one API service only.
 */
#[ORM\Entity(repositoryClass: ApiServiceRepository::class)]
#[UniqueEntity('slug')]
class ApiService extends BaseEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9-]+$/')]
    private ?string $slug = null;

    /**
     * The name of an SVG file of templates/icons/, without the extension.
     */
    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9-]+$/')]
    private ?string $icon = null;

    /**
     * An inactive service refuses every token, and its documentation is hidden.
     */
    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column]
    private int $position = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getTemplate(): string
    {
        return 'docs/services/'.$this->slug.'.html.twig';
    }

    public function __toString(): string
    {
        return (string) $this->slug;
    }
}
