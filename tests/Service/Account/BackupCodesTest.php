<?php

namespace App\Tests\Service\Account;

use App\Entity\Account\User;
use App\Service\Account\BackupCodes;
use PHPUnit\Framework\TestCase;

final class BackupCodesTest extends TestCase
{
    public function testEachCodeWorksOnce(): void
    {
        $user = (new User())->setTotpSecret('SECRET');
        $codes = (new BackupCodes())->renew($user);

        $this->assertCount(8, array_unique($codes));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{4}-\d{4}$/', $codes[0]);
        // The hyphens are optional.
        $this->assertTrue($user->isBackupCode(str_replace('-', '', $codes[3])));

        $user->invalidateBackupCode($codes[3]);

        $this->assertFalse($user->isBackupCode($codes[3]));
        $this->assertTrue($user->isBackupCode($codes[4]));
        $this->assertSame(7, $user->countBackupCodes());
    }

    public function testNewCodesReplaceTheOldOnes(): void
    {
        $user = (new User())->setTotpSecret('SECRET');
        $oldCodes = (new BackupCodes())->renew($user);
        (new BackupCodes())->renew($user);

        $this->assertFalse($user->isBackupCode($oldCodes[0]));
        $this->assertSame(8, $user->countBackupCodes());
    }

    public function testTheCodesDisappearWithTheSecret(): void
    {
        $user = (new User())->setTotpSecret('SECRET');
        (new BackupCodes())->renew($user);

        $user->setTotpSecret(null);

        $this->assertSame(0, $user->countBackupCodes());
    }
}
