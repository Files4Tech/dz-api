<?php

namespace App\Tests\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testGetPasswordReturnsNullWhenNoPasswordIsSet(): void
    {
        $this->assertNull((new User())->getPassword());
    }
}
