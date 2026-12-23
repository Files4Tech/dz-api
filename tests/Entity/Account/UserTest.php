<?php

namespace App\Tests\Entity\Account;

use App\Entity\Account\User;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testGetPasswordReturnsNullWhenNoPasswordIsSet(): void
    {
        $this->assertNull((new User())->getPassword());
    }
}
