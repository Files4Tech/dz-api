<?php

namespace App\Service\Maintenance;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Turns the maintenance mode on and off with a flag file, var/maintenance.flag
 * (parameter app.maintenance_flag).
 *
 * public/index.php reads the flag before the kernel boots: the maintenance page works
 * even when the database or the cache is broken, for example during a deployment.
 * Every visitor sees the page, administrators included. Turn the mode off with
 * "bin/console app:maintenance disable".
 */
final readonly class MaintenanceMode
{
    public function __construct(
        #[Autowire(param: 'app.maintenance_flag')]
        private string $flagPath,
        private ClockInterface $clock,
    ) {
    }

    public function isEnabled(): bool
    {
        return is_file($this->flagPath);
    }

    /**
     * @param ?string $reason shown on the maintenance page instead of the default text
     */
    public function enable(?string $reason = null): void
    {
        $directory = \dirname($this->flagPath);
        if (!is_dir($directory)) {
            mkdir($directory, 0750, true);
        }

        file_put_contents($this->flagPath, json_encode([
            'enabled_at' => $this->clock->now()->format(\DATE_ATOM),
            'reason' => '' === $reason ? null : $reason,
        ], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE), \LOCK_EX);
    }

    public function disable(): void
    {
        if (is_file($this->flagPath)) {
            unlink($this->flagPath);
        }
    }

    /**
     * @return array{enabled_at: ?string, reason: ?string}|null null when the mode is off
     */
    public function getInfo(): ?array
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $data = json_decode((string) file_get_contents($this->flagPath), true);

        return [
            'enabled_at' => \is_array($data) ? ($data['enabled_at'] ?? null) : null,
            'reason' => \is_array($data) ? ($data['reason'] ?? null) : null,
        ];
    }
}
