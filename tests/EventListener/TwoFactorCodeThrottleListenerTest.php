<?php

namespace App\Tests\EventListener;

use App\Factory\Account\UserFactory;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\BackupCodeEvents;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorAuthenticationEvents;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorCodeEvent;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

final class TwoFactorCodeThrottleListenerTest extends KernelTestCase
{
    use ResetDatabase;

    public function testTheBackupCodesAreRefusedAfterFiveWrongCodes(): void
    {
        $event = new TwoFactorCodeEvent(UserFactory::createOne(), '000000');
        $dispatcher = static::getContainer()->get(EventDispatcherInterface::class);
        for ($i = 0; $i < 5; ++$i) {
            $dispatcher->dispatch($event, BackupCodeEvents::CHECK);
            $dispatcher->dispatch($event, TwoFactorAuthenticationEvents::CHECK);
        }

        $this->expectException(TooManyLoginAttemptsAuthenticationException::class);
        $dispatcher->dispatch($event, BackupCodeEvents::CHECK);
    }
}
