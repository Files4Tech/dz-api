<?php

namespace App\Command\Maintenance;

use App\Service\Maintenance\MaintenanceMode;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:maintenance',
    description: 'Turns the maintenance mode on or off, or shows its state. The site and the API answer 503 while it is on.',
)]
final readonly class MaintenanceCommand
{
    public function __construct(private MaintenanceMode $maintenanceMode)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('enable, disable or status')] string $action,
        #[Option('Text of the maintenance page, instead of the default text')] ?string $reason = null,
    ): int {
        switch ($action) {
            case 'enable':
                $this->maintenanceMode->enable($reason);
                $io->success('The maintenance mode is on: every visitor sees the maintenance page, and the API answers 503.');

                return 0;
            case 'disable':
                $this->maintenanceMode->disable();
                $io->success('The maintenance mode is off.');

                return 0;
            case 'status':
                $info = $this->maintenanceMode->getInfo();
                if (null === $info) {
                    $io->writeln('Maintenance mode: off.');

                    return 0;
                }

                $io->writeln('Maintenance mode: <comment>on</comment>, since '.($info['enabled_at'] ?? 'an unknown date').'.');
                if (null !== $info['reason']) {
                    $io->writeln('Text: '.$info['reason']);
                }

                return 0;
            default:
                $io->error(\sprintf('Unknown action "%s". Use enable, disable or status.', $action));

                return 2;
        }
    }
}
