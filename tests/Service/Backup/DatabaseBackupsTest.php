<?php

namespace App\Tests\Service\Backup;

use App\Service\Backup\DatabaseBackups;
use App\Service\Security\StorageEncryption;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Filesystem\Filesystem;

final class DatabaseBackupsTest extends TestCase
{
    private string $directory;
    private StorageEncryption $encryption;
    private DatabaseBackups $backups;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/dzapi_backups_'.bin2hex(random_bytes(4));
        mkdir($this->directory);
        $this->encryption = new StorageEncryption(base64_encode(random_bytes(32)), new NullLogger());
        $this->backups = new DatabaseBackups($this->directory, $this->encryption);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
    }

    public function testListGivesTheNewestBackupFirstWithTheDateOfTheName(): void
    {
        file_put_contents($this->directory.'/dzapi-2026-12-01-03-00-CET.sql.gz', 'old');
        file_put_contents($this->directory.'/dzapi-2026-12-09-03-00-CET.sql.gz', 'new');
        $this->encryption->encryptFile($this->directory.'/dzapi-2026-12-09-03-00-CET.sql.gz');
        file_put_contents($this->directory.'/notes.txt', 'not a backup');

        $list = $this->backups->list();

        $this->assertSame(['dzapi-2026-12-09-03-00-CET.sql.gz', 'dzapi-2026-12-01-03-00-CET.sql.gz'], array_column($list, 'filename'));
        $this->assertEquals(new \DateTimeImmutable('2026-12-09 03:00'), $list[0]['createdAt']);
        $this->assertSame([true, false], array_column($list, 'encrypted'));
    }

    public function testNameOutsideTheFolderIsRefused(): void
    {
        file_put_contents($this->directory.'/../dzapi-outside.sql.gz', 'secret');

        $this->assertNull($this->backups->resolve('../dzapi-outside.sql.gz'));
        $this->assertNull($this->backups->resolve('missing.sql.gz'));
        $this->assertNull($this->backups->prepareDownload('../dzapi-outside.sql.gz'));

        unlink($this->directory.'/../dzapi-outside.sql.gz');
    }

    public function testDownloadOfAnEncryptedBackupIsATemporaryDecryptedFile(): void
    {
        $path = $this->directory.'/dzapi-2026-12-09-03-00-CET.sql.gz';
        file_put_contents($path, 'SQL');
        $this->encryption->encryptFile($path);

        $download = $this->backups->prepareDownload('dzapi-2026-12-09-03-00-CET.sql.gz');

        $this->assertNotNull($download);
        $this->assertTrue($download['temporary']);
        $this->assertSame('SQL', file_get_contents($download['path']));
        unlink($download['path']);
    }
}
