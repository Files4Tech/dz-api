<?php

namespace App\Tests\Service\Security;

use App\Service\Security\StorageEncryption;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class StorageEncryptionTest extends TestCase
{
    public function testValueIsEncryptedAndDecryptedWithTheSameKey(): void
    {
        $encryption = $this->encryption(random_bytes(32));

        $encrypted = $encryption->encrypt('JBSWY3DPEHPK3PXP');

        $this->assertNotNull($encrypted);
        $this->assertStringStartsWith('ENC1:', $encrypted);
        $this->assertNotSame($encrypted, $encryption->encrypt('JBSWY3DPEHPK3PXP'), 'Each encryption uses a new IV.');
        $this->assertSame('JBSWY3DPEHPK3PXP', $encryption->decrypt($encrypted));
    }

    public function testAnotherKeyOrAChangedValueCannotBeDecrypted(): void
    {
        $encrypted = (string) $this->encryption(random_bytes(32))->encrypt('secret');

        $this->assertNull($this->encryption(random_bytes(32))->decrypt($encrypted));
        $this->assertNull($this->encryption(random_bytes(32))->decrypt(substr($encrypted, 0, -4).'AAAA'));
    }

    public function testEncryptionIsOffWithoutAValidKey(): void
    {
        $this->assertFalse((new StorageEncryption(null, new NullLogger()))->isEnabled());
        $this->assertFalse((new StorageEncryption('', new NullLogger()))->isEnabled());
        $this->assertFalse((new StorageEncryption(base64_encode('too short'), new NullLogger()))->isEnabled());
        $this->assertNull((new StorageEncryption(null, new NullLogger()))->encrypt('secret'));
    }

    public function testFileIsEncryptedInPlaceThenDecryptedToATemporaryFile(): void
    {
        $encryption = $this->encryption(random_bytes(32));
        $path = (string) tempnam(sys_get_temp_dir(), 'dzapi_test_');
        file_put_contents($path, gzencode('CREATE TABLE user (id INT);'));

        $this->assertTrue($encryption->encryptFile($path));
        $this->assertTrue($encryption->isEncryptedFile($path));
        $this->assertTrue($encryption->encryptFile($path), 'An encrypted file is not encrypted twice.');

        $decrypted = (string) $encryption->decryptToTemporaryFile($path);
        $this->assertSame('CREATE TABLE user (id INT);', gzdecode((string) file_get_contents($decrypted)));

        unlink($path);
        unlink($decrypted);
    }

    private function encryption(string $key): StorageEncryption
    {
        return new StorageEncryption(base64_encode($key), new NullLogger());
    }
}
