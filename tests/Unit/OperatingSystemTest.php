<?php

namespace Laravel\Dusk\Tests\Unit;

use Laravel\Dusk\OperatingSystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OperatingSystemTest extends TestCase
{
    public function test_it_matches_possible_os()
    {
        $this->assertTrue(\in_array(OperatingSystem::id(), OperatingSystem::all()));
    }

    public function test_it_has_correct_os()
    {
        $this->assertSame([
            'linux',
            'linux-arm',
            'mac',
            'mac-intel',
            'mac-arm',
            'win',
        ], OperatingSystem::all());
    }

    public function test_it_can_resolve_chrome_version_commands()
    {
        foreach (OperatingSystem::all() as $os) {
            $commands = OperatingSystem::chromeVersionCommands($os);

            $this->assertTrue(is_array($commands), 'Commands should be an array');
            $this->assertFalse(empty($commands), 'Commands should not be empty');
        }
    }

    public function test_it_cant_resolve_invalid_chrome_version_commands()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('Unable to find commands for Operating System [window_os]');

        OperatingSystem::chromeVersionCommands('window_os');
    }

    #[DataProvider('resolveChromeDriverSlugDataProvider')]
    public function test_it_can_resolve_chromedriver_slug($os, $expected)
    {
        $this->assertSame($expected, OperatingSystem::chromeDriverSlug($os));
    }

    public function test_it_cant_resolve_invalid_chromedriver_slug()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('Unable to find ChromeDriver slug for Operating System [window_os]');

        OperatingSystem::chromeDriverSlug('window_os');
    }

    public static function resolveChromeDriverSlugDataProvider()
    {
        yield ['linux', 'linux64'];
        yield ['linux-arm', 'linux-arm64'];
        yield ['mac', 'mac-x64'];
        yield ['mac-intel', 'mac-x64'];
        yield ['mac-arm', 'mac-arm64'];
        yield ['win', 'win32'];
    }
}
