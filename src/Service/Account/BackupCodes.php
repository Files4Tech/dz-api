<?php

namespace App\Service\Account;

use App\Entity\Account\User;

/**
 * The backup codes of the two-factor authentication: each one replaces, once, the code
 * of the authenticator app, for a member who lost the phone.
 *
 * The codes have digits only, like the codes of the app, because the two share one field
 * with a numeric keyboard.
 */
final class BackupCodes
{
    private const COUNT = 8;

    /**
     * Replaces the codes of the user. The caller saves the user and shows the codes: only
     * their hashes are kept.
     *
     * @return list<string> Such as "1234-5678-9012"
     */
    public function renew(User $user): array
    {
        $codes = [];
        while (\count($codes) < self::COUNT) {
            $digits = str_pad((string) random_int(0, 10 ** User::BACKUP_CODE_LENGTH - 1), User::BACKUP_CODE_LENGTH, '0', \STR_PAD_LEFT);
            $codes[$digits] = implode('-', str_split($digits, 4));
        }

        // A slow hash: 12 digits would be found quickly in a stolen database with a fast one.
        $user->setBackupCodes(array_map(
            static fn (int|string $digits): string => password_hash((string) $digits, \PASSWORD_BCRYPT, ['cost' => 10]),
            array_keys($codes),
        ));

        return array_values($codes);
    }
}
