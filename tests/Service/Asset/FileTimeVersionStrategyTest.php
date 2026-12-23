<?php

namespace App\Tests\Service\Asset;

use App\Service\Asset\FileTimeVersionStrategy;
use PHPUnit\Framework\TestCase;

final class FileTimeVersionStrategyTest extends TestCase
{
    public function testTheVersionIsTheDateOfTheFile(): void
    {
        $strategy = new FileTimeVersionStrategy(__DIR__);

        $this->assertSame('FileTimeVersionStrategyTest.php?v='.filemtime(__FILE__), $strategy->applyVersion('FileTimeVersionStrategyTest.php'));
    }

    public function testAMissingFileHasNoVersion(): void
    {
        $this->assertSame('missing.css', (new FileTimeVersionStrategy(__DIR__))->applyVersion('missing.css'));
    }
}
