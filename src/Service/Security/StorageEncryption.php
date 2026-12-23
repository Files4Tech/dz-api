<?php

namespace App\Service\Security;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Encrypts files and short values at rest with AES-256-GCM and the key APP_STORAGE_KEY:
 * the backups of the database and the TOTP secrets of the two-factor authentication.
 *
 * The key is 32 random bytes encoded in base64. Generate it on the server with
 * php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
 * and put it in .env.local. Without the key, the encrypted backups cannot be read:
 * keep a copy of the key outside the server.
 *
 * An encrypted value starts with "ENC1:", then the base64 of IV (12 bytes), tag (16 bytes)
 * and ciphertext. The format is the one of clicease, so a backup can move between the two.
 */
final class StorageEncryption
{
    private const CIPHER = 'aes-256-gcm';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;
    private const PREFIX = 'ENC1:';

    private ?string $key = null;
    private bool $keyChecked = false;

    public function __construct(
        #[Autowire('%env(default::APP_STORAGE_KEY)%')]
        #[\SensitiveParameter]
        private readonly ?string $storageKey,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * True when APP_STORAGE_KEY holds a valid key.
     */
    public function isEnabled(): bool
    {
        return null !== $this->key();
    }

    public function isEncryptedValue(string $value): bool
    {
        return str_starts_with($value, self::PREFIX);
    }

    public function isEncryptedFile(string $path): bool
    {
        $handle = @fopen($path, 'r');
        if (false === $handle) {
            return false;
        }

        $header = fread($handle, \strlen(self::PREFIX));
        fclose($handle);

        return self::PREFIX === $header;
    }

    /**
     * @return ?string null when the key is missing or OpenSSL fails
     */
    public function encrypt(#[\SensitiveParameter] string $plaintext): ?string
    {
        $key = $this->key();
        if (null === $key) {
            return null;
        }

        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $key, \OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LENGTH);

        return false === $ciphertext ? null : self::PREFIX.base64_encode($iv.$tag.$ciphertext);
    }

    /**
     * @return ?string null when the value is not encrypted, the key is missing or wrong, or the value was changed
     */
    public function decrypt(string $value): ?string
    {
        $key = $this->key();
        if (null === $key || !$this->isEncryptedValue($value)) {
            return null;
        }

        $payload = base64_decode(substr($value, \strlen(self::PREFIX)), true);
        if (false === $payload || \strlen($payload) < self::IV_LENGTH + self::TAG_LENGTH) {
            return null;
        }

        $plaintext = openssl_decrypt(
            substr($payload, self::IV_LENGTH + self::TAG_LENGTH),
            self::CIPHER,
            $key,
            \OPENSSL_RAW_DATA,
            substr($payload, 0, self::IV_LENGTH),
            substr($payload, self::IV_LENGTH, self::TAG_LENGTH),
        );

        return false === $plaintext ? null : $plaintext;
    }

    /**
     * Encrypts the file in place. True when the file is encrypted, also when it already was.
     */
    public function encryptFile(string $path): bool
    {
        if ($this->isEncryptedFile($path)) {
            return true;
        }

        $plaintext = @file_get_contents($path);
        $encrypted = false === $plaintext ? null : $this->encrypt($plaintext);
        if (null === $encrypted || false === file_put_contents($path, $encrypted, \LOCK_EX)) {
            $this->logger->error('The file could not be encrypted.', ['file' => basename($path)]);

            return false;
        }

        return true;
    }

    /**
     * Decrypts the file to a temporary file, readable by the owner only. The caller deletes it.
     *
     * @return ?string the path of the temporary file, or null when the file cannot be decrypted
     */
    public function decryptToTemporaryFile(string $path): ?string
    {
        $content = @file_get_contents($path);
        $plaintext = false === $content ? null : $this->decrypt($content);
        if (null === $plaintext) {
            $this->logger->error('The file could not be decrypted.', ['file' => basename($path)]);

            return null;
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'dzapi_');
        if (false === $temporaryPath) {
            return null;
        }

        chmod($temporaryPath, 0600);
        file_put_contents($temporaryPath, $plaintext);

        return $temporaryPath;
    }

    private function key(): ?string
    {
        if ($this->keyChecked) {
            return $this->key;
        }

        $this->keyChecked = true;
        if (null === $this->storageKey || '' === $this->storageKey) {
            return null;
        }

        $key = base64_decode($this->storageKey, true);
        if (false === $key || 32 !== \strlen($key)) {
            $this->logger->error('APP_STORAGE_KEY is not 32 bytes encoded in base64: the encryption is off.');

            return null;
        }

        return $this->key = $key;
    }
}
