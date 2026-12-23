<?php

namespace App\Entity\Docs;

use App\Entity\BaseEntity;
use App\Repository\Docs\ChangelogVersionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * One version of the site, shown on the changelog page of the documentation.
 *
 * Each change is one line of the text, in each language of the site.
 * The command app:docs:sync-changelog creates the versions of App\Service\Docs\ChangelogHistory.
 */
#[ORM\Entity(repositoryClass: ChangelogVersionRepository::class)]
#[UniqueEntity('version', message: 'changelog_version.already_exists')]
class ChangelogVersion extends BaseEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Semantic version: MAJOR.MINOR.PATCH, see https://semver.org. */
    #[ORM\Column(length: 20, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^\d+\.\d+\.\d+$/', message: 'changelog_version.version_format')]
    private ?string $version = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $releasedAt = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $changesFr = null;

    /** Empty: the page shows the French text. */
    #[ORM\Column(type: Types::TEXT)]
    private string $changesEn = '';

    /** Empty: the page shows the French text. */
    #[ORM\Column(type: Types::TEXT)]
    private string $changesAr = '';

    public function __toString(): string
    {
        return (string) $this->version;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVersion(): ?string
    {
        return $this->version;
    }

    public function setVersion(?string $version): static
    {
        $this->version = null !== $version ? trim($version) : null;

        return $this;
    }

    public function getReleasedAt(): ?\DateTimeImmutable
    {
        return $this->releasedAt;
    }

    public function setReleasedAt(?\DateTimeImmutable $releasedAt): static
    {
        $this->releasedAt = $releasedAt;

        return $this;
    }

    public function getChangesFr(): ?string
    {
        return $this->changesFr;
    }

    public function setChangesFr(?string $changesFr): static
    {
        $this->changesFr = $changesFr;

        return $this;
    }

    public function getChangesEn(): string
    {
        return $this->changesEn;
    }

    public function setChangesEn(?string $changesEn): static
    {
        $this->changesEn = (string) $changesEn;

        return $this;
    }

    public function getChangesAr(): string
    {
        return $this->changesAr;
    }

    public function setChangesAr(?string $changesAr): static
    {
        $this->changesAr = (string) $changesAr;

        return $this;
    }

    /**
     * The changes in the language of the page, one per line of the text. The French text
     * replaces an empty text.
     *
     * @return list<string>
     */
    public function getChanges(string $locale): array
    {
        $text = match ($locale) {
            'en' => $this->changesEn,
            'ar' => $this->changesAr,
            default => null,
        };
        if ('' === trim((string) $text)) {
            $text = $this->changesFr;
        }

        return array_values(array_filter(
            array_map(trim(...), preg_split('/\R/', (string) $text) ?: []),
            static fn (string $line): bool => '' !== $line,
        ));
    }
}
