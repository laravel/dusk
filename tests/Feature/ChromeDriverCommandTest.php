<?php

namespace Laravel\Dusk\Tests\Feature;

use Exception;
use Illuminate\Contracts\Console\Kernel;
use Laravel\Dusk\Console\ChromeDriverCommand;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ChromeDriverCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        FakeChromeDriverCommand::$installed = [];

        $this->app[Kernel::class]->registerCommand(new FakeChromeDriverCommand);
    }

    public function test_all_includes_linux_arm_when_available()
    {
        $this->artisan('dusk:chrome-driver', ['version' => '153.0.7922.0', '--all' => true])->assertSuccessful();

        $this->assertContains('linux-arm', FakeChromeDriverCommand::$installed);
    }

    public function test_all_skips_linux_arm_before_it_is_available()
    {
        $this->artisan('dusk:chrome-driver', ['version' => '152.0.7880.0', '--all' => true])->assertSuccessful();

        $this->assertNotContains('linux-arm', FakeChromeDriverCommand::$installed);
        $this->assertContains('linux', FakeChromeDriverCommand::$installed);
    }

    #[DataProvider('unsupportedVersionDataProvider')]
    public function test_versions_older_than_115_are_not_supported($version)
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('ChromeDriver versions older than 115 are not supported.');

        $this->artisan('dusk:chrome-driver', ['version' => $version])->run();
    }

    public static function unsupportedVersionDataProvider()
    {
        yield ['114'];
        yield ['69'];
        yield ['114.0.5735.90'];
    }
}

class FakeChromeDriverCommand extends ChromeDriverCommand
{
    public static $installed = [];

    protected function download($version, $os): string
    {
        static::$installed[] = $os;

        return $os;
    }

    protected function extract($archive): string
    {
        return $archive;
    }

    protected function rename($binary, $os): void
    {
    }
}
