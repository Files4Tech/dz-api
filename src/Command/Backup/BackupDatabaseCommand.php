<?php

namespace App\Command\Backup;

use App\Service\Backup\DatabaseBackups;
use App\Service\Security\StorageEncryption;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Saves the database in files/dump: mariadb-dump (or mysqldump), gzip, then AES-256-GCM
 * with APP_STORAGE_KEY. Then it encrypts the older backups that are not encrypted yet,
 * and deletes the backups older than 15 days.
 *
 * Run it every day with a cron job. Without APP_STORAGE_KEY, the backup is saved
 * without encryption and the command shows a warning.
 */
#[AsCommand(
    name: 'app:backup-database',
    description: 'Saves the database in files/dump, compressed and encrypted, and deletes the backups older than 15 days.',
)]
final readonly class BackupDatabaseCommand
{
    public function __construct(
        private Connection $connection,
        private DatabaseBackups $backups,
        private StorageEncryption $encryption,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Encrypt the backups of files/dump that are not encrypted yet, without a new backup')] bool $encryptOnly = false,
    ): int {
        $directory = $this->backups->getDirectory();
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            $io->error(\sprintf('The folder %s cannot be created.', $directory));

            return 1;
        }

        if ($encryptOnly) {
            if (!$this->encryption->isEnabled()) {
                $io->error('APP_STORAGE_KEY is missing or invalid: nothing can be encrypted.');

                return 1;
            }
            $this->encryptOldBackups($io);

            return 0;
        }

        $path = $this->dump($io, $directory);
        if (null === $path) {
            return 1;
        }

        if (!$this->encryption->isEnabled()) {
            $io->warning('APP_STORAGE_KEY is missing or invalid: the backup is not encrypted.');
        } elseif (!$this->encryption->encryptFile($path)) {
            $io->error('The backup could not be encrypted: it stays in clear text.');
        }

        $this->encryptOldBackups($io);
        $this->deleteOldBackups($io);
        $io->success(\sprintf('Backup saved: %s', basename($path)));

        return 0;
    }

    /**
     * @return ?string the path of the new backup, or null when the dump failed
     */
    private function dump(SymfonyStyle $io, string $directory): ?string
    {
        $finder = new ExecutableFinder();
        $binary = $finder->find('mariadb-dump') ?? $finder->find('mysqldump');
        if (null === $binary) {
            $io->error('Neither mariadb-dump nor mysqldump is installed.');

            return null;
        }

        $params = $this->connection->getParams();
        $database = (string) ($params['dbname'] ?? '');
        $now = $this->clock->now();
        $path = \sprintf('%s/%s-%s-%s.sql.gz', $directory, $database, $now->format('Y-m-d-H-i'), $now->format('T'));

        // --no-tablespaces: the shared hosting does not give the PROCESS privilege.
        $process = new Process([
            $binary,
            '--single-transaction',
            '--quick',
            '--no-tablespaces',
            '--default-character-set=utf8mb4',
            '--user='.($params['user'] ?? ''),
            '--host='.($params['host'] ?? 'localhost'),
            '--port='.($params['port'] ?? 3306),
            $database,
        ], env: ['MYSQL_PWD' => (string) ($params['password'] ?? '')]);
        // The password is in the environment of the process: "ps" does not show it.
        $process->setTimeout(600);

        $file = gzopen($path, 'wb9');
        if (false === $file) {
            $io->error(\sprintf('The file %s cannot be written.', $path));

            return null;
        }

        $process->run(static function (string $type, string $buffer) use ($file): void {
            if (Process::OUT === $type) {
                gzwrite($file, $buffer);
            }
        });
        gzclose($file);
        chmod($path, 0640);

        if (!$process->isSuccessful()) {
            unlink($path);
            $io->error('The dump failed: '.trim($process->getErrorOutput()));

            return null;
        }

        return $path;
    }

    /**
     * The backups made before APP_STORAGE_KEY was set are encrypted too.
     */
    private function encryptOldBackups(SymfonyStyle $io): void
    {
        if (!$this->encryption->isEnabled()) {
            return;
        }

        foreach ($this->backups->list() as $backup) {
            if ($backup['encrypted']) {
                continue;
            }

            $path = $this->backups->getDirectory().'/'.$backup['filename'];
            if ($this->encryption->encryptFile($path)) {
                $io->writeln(\sprintf('Encrypted: %s', $backup['filename']));
            } else {
                $io->error(\sprintf('Not encrypted: %s', $backup['filename']));
            }
        }
    }

    private function deleteOldBackups(SymfonyStyle $io): void
    {
        $limit = $this->clock->now()->modify(\sprintf('-%d days', DatabaseBackups::RETENTION_DAYS));
        foreach ($this->backups->list() as $backup) {
            if ($backup['createdAt'] < $limit) {
                unlink($this->backups->getDirectory().'/'.$backup['filename']);
                $io->writeln(\sprintf('Deleted, older than %d days: %s', DatabaseBackups::RETENTION_DAYS, $backup['filename']));
            }
        }
    }
}
