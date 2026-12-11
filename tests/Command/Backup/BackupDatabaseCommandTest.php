<?php

namespace App\Tests\Command\Backup;

use App\Service\Backup\DatabaseBackups;
use App\Service\Security\StorageEncryption;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\ExecutableFinder;

final class BackupDatabaseCommandTest extends KernelTestCase
{
    private CommandTester $command;
    private DatabaseBackups $backups;
    private StorageEncryption $encryption;

    protected function setUp(): void
    {
        $this->command = new CommandTester((new Application(self::bootKernel()))->find('app:backup-database'));
        $this->backups = static::getContainer()->get(DatabaseBackups::class);
        $this->encryption = static::getContainer()->get(StorageEncryption::class);
        (new Filesystem())->remove($this->backups->getDirectory());
        mkdir($this->backups->getDirectory(), 0750, true);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->backups->getDirectory());
        parent::tearDown();
    }

    public function testEncryptOnlyEncryptsTheBackupsInClearText(): void
    {
        $path = $this->backups->getDirectory().'/dzapi-2026-12-01-03-00-CET.sql.gz';
        file_put_contents($path, gzencode('SQL'));

        $this->command->execute(['--encrypt-only' => true]);

        $this->command->assertCommandIsSuccessful();
        $this->assertTrue($this->encryption->isEncryptedFile($path));
        $this->assertCount(1, $this->backups->list());
    }

    public function testBackupIsEncryptedAndTheOldBackupsAreDeleted(): void
    {
        $finder = new ExecutableFinder();
        if (null === ($finder->find('mariadb-dump') ?? $finder->find('mysqldump'))) {
            $this->markTestSkipped('mariadb-dump and mysqldump are not installed.');
        }
        $old = $this->backups->getDirectory().'/dzapi-'.(new \DateTimeImmutable('-20 days'))->format('Y-m-d-H-i').'-CET.sql.gz';
        file_put_contents($old, 'old');

        $this->command->execute([]);

        $this->command->assertCommandIsSuccessful($this->command->getDisplay());
        $this->assertFileDoesNotExist($old);
        $backups = $this->backups->list();
        $this->assertCount(1, $backups);
        $this->assertTrue($backups[0]['encrypted']);

        $download = $this->backups->prepareDownload($backups[0]['filename']);
        $this->assertNotNull($download);
        $this->assertStringContainsString('CREATE TABLE', (string) gzdecode((string) file_get_contents($download['path'])));
        unlink($download['path']);
    }
}
