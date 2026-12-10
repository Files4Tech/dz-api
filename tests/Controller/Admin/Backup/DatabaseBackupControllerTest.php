<?php

namespace App\Tests\Controller\Admin\Backup;

use App\Factory\Account\UserFactory;
use App\Service\Backup\DatabaseBackups;
use App\Service\Security\StorageEncryption;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DatabaseBackupControllerTest extends WebTestCase
{
    use ResetDatabase;

    private const FILENAME = 'dzapi-2026-12-09-03-00-CET.sql.gz';

    protected function tearDown(): void
    {
        (new Filesystem())->remove(static::getContainer()->get(DatabaseBackups::class)->getDirectory());
        parent::tearDown();
    }

    public function testAdministratorSeesTheBackupsAndDownloadsOneDecrypted(): void
    {
        $client = static::createClient();
        $directory = static::getContainer()->get(DatabaseBackups::class)->getDirectory();
        (new Filesystem())->dumpFile($directory.'/'.self::FILENAME, 'SQL DUMP');
        static::getContainer()->get(StorageEncryption::class)->encryptFile($directory.'/'.self::FILENAME);
        $client->loginUser(UserFactory::new()->admin()->create());

        $client->request('GET', '/admin/backups');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('table', self::FILENAME);
        $this->assertSelectorTextContains('table', 'Chiffrée');

        $client->request('GET', '/admin/backups/'.self::FILENAME);
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Disposition', 'attachment; filename='.self::FILENAME);
        $this->assertSame('SQL DUMP', $client->getInternalResponse()->getContent());
    }

    public function testMemberCannotSeeTheBackups(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::createOne());

        $client->request('GET', '/admin/backups');

        $this->assertResponseStatusCodeSame(403);
    }
}
