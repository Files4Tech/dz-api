<?php

namespace App\Tests\Command\Maintenance;

use App\Service\Maintenance\MaintenanceMode;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class MaintenanceCommandTest extends KernelTestCase
{
    private CommandTester $command;
    private MaintenanceMode $maintenanceMode;

    protected function setUp(): void
    {
        $this->command = new CommandTester((new Application(self::bootKernel()))->find('app:maintenance'));
        $this->maintenanceMode = static::getContainer()->get(MaintenanceMode::class);
    }

    protected function tearDown(): void
    {
        $this->maintenanceMode->disable();
        parent::tearDown();
    }

    public function testCommandTurnsTheModeOnAndOff(): void
    {
        $this->command->execute(['action' => 'enable', '--reason' => 'Mise à jour de la base']);
        $this->command->assertCommandIsSuccessful();
        $this->assertTrue($this->maintenanceMode->isEnabled());
        $this->assertSame('Mise à jour de la base', $this->maintenanceMode->getInfo()['reason'] ?? null);

        $this->command->execute(['action' => 'status']);
        $this->assertStringContainsString('Mise à jour de la base', $this->command->getDisplay());

        $this->command->execute(['action' => 'disable']);
        $this->command->assertCommandIsSuccessful();
        $this->assertFalse($this->maintenanceMode->isEnabled());
        $this->assertNull($this->maintenanceMode->getInfo());
    }

    public function testUnknownActionFails(): void
    {
        $this->assertSame(2, $this->command->execute(['action' => 'start']));
        $this->assertFalse($this->maintenanceMode->isEnabled());
    }
}
