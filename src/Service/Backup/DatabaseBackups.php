<?php

namespace App\Service\Backup;

use App\Service\Security\StorageEncryption;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;

/**
 * The backups of the database that app:backup-database writes in files/dump
 * (parameter app.backup_dir): the list, and the file to download, decrypted.
 *
 * The name of a backup is "<database>-<Y-m-d-H-i>-<time zone>.sql.gz".
 */
final readonly class DatabaseBackups
{
    /** The backups older than this number of days are deleted after each new backup. */
    public const RETENTION_DAYS = 15;

    public function __construct(
        #[Autowire(param: 'app.backup_dir')]
        private string $directory,
        private StorageEncryption $encryption,
    ) {
    }

    public function getDirectory(): string
    {
        return $this->directory;
    }

    /**
     * The newest backup first.
     *
     * @return list<array{filename: string, createdAt: \DateTimeImmutable, size: int, encrypted: bool}>
     */
    public function list(): array
    {
        if (!is_dir($this->directory)) {
            return [];
        }

        $backups = [];
        foreach ((new Finder())->files()->in($this->directory)->depth(0)->name(['*.sql.gz', '*.sql']) as $file) {
            $backups[] = [
                'filename' => $file->getFilename(),
                'createdAt' => self::dateOf($file->getFilename(), $file->getMTime()),
                'size' => $file->getSize(),
                'encrypted' => $this->encryption->isEncryptedFile($file->getPathname()),
            ];
        }

        usort($backups, static fn (array $a, array $b): int => $b['createdAt'] <=> $a['createdAt']);

        return $backups;
    }

    /**
     * The date in the name of the file. The modification time of the file is not reliable:
     * the encryption rewrites the file.
     */
    public static function dateOf(string $filename, int $modifiedAt): \DateTimeImmutable
    {
        if (preg_match('/(\d{4}-\d{2}-\d{2}-\d{2}-\d{2})(?:-[A-Za-z0-9+]+)?\.sql(?:\.gz)?$/', $filename, $matches)) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d-H-i', $matches[1]);
            if (false !== $date) {
                return $date;
            }
        }

        return (new \DateTimeImmutable())->setTimestamp($modifiedAt);
    }

    /**
     * The absolute path of a backup of the folder, or null. The name must be a plain file
     * name: "../" or a folder is refused.
     */
    public function resolve(string $filename): ?string
    {
        if ('' === $filename || $filename !== basename($filename) || !preg_match('/\.sql(\.gz)?$/', $filename)) {
            return null;
        }

        $directory = realpath($this->directory);
        $path = realpath($this->directory.'/'.$filename);
        if (false === $directory || false === $path || !is_file($path) || \dirname($path) !== $directory) {
            return null;
        }

        return $path;
    }

    /**
     * The file to send for the download. An encrypted backup is decrypted to a temporary
     * file, and $temporary is true: the caller deletes it after sending it.
     *
     * @return array{path: string, temporary: bool}|null null when the backup does not exist or cannot be decrypted
     */
    public function prepareDownload(string $filename): ?array
    {
        $path = $this->resolve($filename);
        if (null === $path) {
            return null;
        }

        if (!$this->encryption->isEncryptedFile($path)) {
            return ['path' => $path, 'temporary' => false];
        }

        $decrypted = $this->encryption->decryptToTemporaryFile($path);

        return null === $decrypted ? null : ['path' => $decrypted, 'temporary' => true];
    }
}
